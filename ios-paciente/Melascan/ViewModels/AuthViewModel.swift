import Foundation

class AuthViewModel: ObservableObject {
    @Published var isAuthenticated: Bool = false
    @Published var needsProfileCompletion: Bool = false
    @Published var currentUser: User?
    @Published var isLoading: Bool = false
    @Published var errorMessage: String?
    @Published var noticeMessage: String?
    @Published var savedBiometricUserName: String? = KeychainHelper.getBiometricUserName()
    
    init() {
        NotificationCenter.default.addObserver(
            forName: NSNotification.Name("MelascanSessionExpired"),
            object: nil,
            queue: .main
        ) { [weak self] _ in
            self?.forceLocalLogout(message: "Tu sesión expiró. Inicia sesión nuevamente.")
        }
        
        if KeychainHelper.getToken() != nil {
            Task {
                await restoreSession()
            }
        }
    }
    
    func restoreSession() async {
        do {
            let user = try await APIService.shared.fetchMe()
            await MainActor.run {
                self.currentUser = user
                self.needsProfileCompletion = (user.perfil == nil)
                self.isAuthenticated = true
            }
            await enrollQuickFaceID(for: user)
        } catch {
            await MainActor.run {
                KeychainHelper.deleteToken()
                self.isAuthenticated = false
                self.currentUser = nil
            }
        }
    }
    
    private func finishSignIn(user: User) async {
        await MainActor.run {
            self.currentUser = user
            self.needsProfileCompletion = (user.perfil == nil)
            self.isAuthenticated = true
            self.isLoading = false
        }
        await enrollQuickFaceID(for: user)
    }
    
    private func enrollQuickFaceID(for user: User) async {
        if let bioToken = try? await APIService.shared.enrollBiometricToken() {
            let displayName = user.perfil?.nombreCompleto ?? user.name
            await MainActor.run {
                KeychainHelper.saveBiometricToken(bioToken, userName: displayName)
                self.savedBiometricUserName = displayName
            }
        }
    }
    
    // MARK: - 1. Login tradicional con Correo y Contraseña
    
    func login(email: String, password: String) async {
        await MainActor.run {
            isLoading = true
            errorMessage = nil
            noticeMessage = nil
        }
        
        let trimmedEmail = email.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmedEmail.isEmpty, !password.isEmpty else {
            await MainActor.run {
                errorMessage = "Ingresa tu correo y contraseña."
                isLoading = false
            }
            return
        }
        
        do {
            let remoteUser = try await APIService.shared.login(email: trimmedEmail, password: password)
            await finishSignIn(user: remoteUser)
        } catch {
            await MainActor.run {
                self.errorMessage = error.localizedDescription
                self.isLoading = false
            }
        }
    }
    
    // MARK: - 2. Continuar con Google (OAuth 2.0 Nativo iOS)
    
    func signInWithGoogle() async {
        await MainActor.run {
            errorMessage = nil
            noticeMessage = nil
        }
        
        guard let authURL = URL(string: "\(APIService.shared.baseURL)/api/v1/mobile/oauth/google/redirect?role=patient") else {
            await MainActor.run {
                errorMessage = "URL de servidor inválida."
            }
            return
        }
        
        do {
            let callbackURL = try await GoogleOAuthSessionManager.shared.startFlow(
                url: authURL,
                callbackScheme: "melascan"
            )
            let items = URLComponents(url: callbackURL, resolvingAgainstBaseURL: false)?.queryItems ?? []
            if let err = items.first(where: { $0.name == "error" })?.value {
                await MainActor.run {
                    self.errorMessage = err
                }
                return
            }
            guard let token = items.first(where: { $0.name == "token" })?.value, !token.isEmpty else {
                await MainActor.run {
                    self.errorMessage = "No se recibió el token de acceso desde Google."
                }
                return
            }
            
            await MainActor.run { isLoading = true }
            let remoteUser = try await APIService.shared.completeGoogleToken(token)
            await finishSignIn(user: remoteUser)
        } catch let error as NSError where error.domain == "GoogleOAuth" && error.code == 1 {
            // El usuario cerró la ventana de Google voluntariamente
        } catch {
            await MainActor.run {
                self.errorMessage = error.localizedDescription
                self.isLoading = false
            }
        }
    }
    
    // MARK: - 3. Entrada Rápida con Face ID
    
    func loginWithFaceID() async {
        guard let bioToken = KeychainHelper.getBiometricToken() else {
            await MainActor.run {
                errorMessage = "Inicia sesión una vez con tu cuenta para activar Face ID."
            }
            return
        }
        
        await MainActor.run {
            errorMessage = nil
            noticeMessage = nil
        }
        
        let verified = await PatientBiometricAuth.authenticate(reason: "Verifica tu identidad para entrar a Melascan")
        guard verified else { return }
        
        await MainActor.run { isLoading = true }
        do {
            let remoteUser = try await APIService.shared.loginWithBiometricToken(bioToken)
            await finishSignIn(user: remoteUser)
        } catch {
            await MainActor.run {
                KeychainHelper.deleteBiometricToken()
                self.savedBiometricUserName = nil
                self.errorMessage = error.localizedDescription
                self.isLoading = false
            }
        }
    }
    
    // MARK: - 4. Acceso sin contraseña (Código OTP de 6 dígitos al correo)
    
    func sendOtpCode(email: String) async -> (ok: Bool, devCode: String?, message: String) {
        let trimmed = email.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmed.isEmpty else {
            return (false, nil, "Escribe tu correo electrónico.")
        }
        do {
            let resp = try await APIService.shared.sendLoginOtp(email: trimmed)
            return (true, resp.dev_code, resp.message)
        } catch {
            return (false, nil, error.localizedDescription)
        }
    }
    
    func verifyOtpCode(email: String, code: String) async -> (ok: Bool, error: String?) {
        let trimmedEmail = email.trimmingCharacters(in: .whitespacesAndNewlines)
        let trimmedCode = code.trimmingCharacters(in: .whitespacesAndNewlines)
        guard trimmedCode.count == 6 else {
            return (false, "Ingresa los 6 dígitos del código.")
        }
        do {
            let remoteUser = try await APIService.shared.verifyLoginOtp(email: trimmedEmail, code: trimmedCode)
            await finishSignIn(user: remoteUser)
            return (true, nil)
        } catch {
            return (false, error.localizedDescription)
        }
    }
    
    // MARK: - 5. Recuperar contraseña con código de 6 dígitos
    
    func sendPasswordReset(email: String) async -> (ok: Bool, devCode: String?, message: String) {
        let trimmed = email.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmed.isEmpty else {
            return (false, nil, "Escribe tu correo registrado.")
        }
        do {
            let resp = try await APIService.shared.sendPasswordResetCode(email: trimmed)
            return (true, resp.dev_code, resp.message)
        } catch {
            return (false, nil, error.localizedDescription)
        }
    }
    
    func confirmPasswordReset(email: String, code: String, newPassword: String, confirmPassword: String) async -> (ok: Bool, message: String) {
        guard newPassword.count >= 6 else {
            return (false, "La nueva contraseña debe tener mínimo 6 caracteres.")
        }
        guard newPassword == confirmPassword else {
            return (false, "Las contraseñas no coinciden.")
        }
        do {
            let msg = try await APIService.shared.resetPassword(
                email: email.trimmingCharacters(in: .whitespacesAndNewlines),
                code: code.trimmingCharacters(in: .whitespacesAndNewlines),
                newPassword: newPassword
            )
            await MainActor.run {
                self.noticeMessage = msg
            }
            return (true, msg)
        } catch {
            return (false, error.localizedDescription)
        }
    }
    
    // MARK: - 6. Registro de Cuenta Nueva
    
    func register(name: String, email: String, password: String, confirmPassword: String) async -> Bool {
        await MainActor.run {
            isLoading = true
            errorMessage = nil
        }
        
        let trimmedName = name.trimmingCharacters(in: .whitespacesAndNewlines)
        let trimmedEmail = email.trimmingCharacters(in: .whitespacesAndNewlines)
        
        guard !trimmedName.isEmpty, !trimmedEmail.isEmpty, !password.isEmpty else {
            await MainActor.run {
                errorMessage = "Completa todos los campos obligatorios."
                isLoading = false
            }
            return false
        }
        
        guard password.count >= 6 else {
            await MainActor.run {
                errorMessage = "La contraseña debe tener al menos 6 caracteres."
                isLoading = false
            }
            return false
        }
        
        guard password == confirmPassword else {
            await MainActor.run {
                errorMessage = "Las contraseñas no coinciden."
                isLoading = false
            }
            return false
        }
        
        do {
            let remoteUser = try await APIService.shared.register(
                name: trimmedName,
                email: trimmedEmail,
                password: password
            )
            await finishSignIn(user: remoteUser)
            return true
        } catch {
            await MainActor.run {
                self.errorMessage = error.localizedDescription
                self.isLoading = false
            }
            return false
        }
    }
    
    func saveProfile(
        nombreCompleto: String,
        edad: Int,
        dondeNacio: String,
        ubicacionActual: String,
        plataforma: String,
        colorCabello: String,
        colorPiel: String
    ) {
        Task {
            await MainActor.run { isLoading = true; errorMessage = nil }
            do {
                let remoteUpdated = try await APIService.shared.saveProfile(
                    nombreCompleto: nombreCompleto,
                    edad: edad,
                    dondeNacio: dondeNacio,
                    ubicacionActual: ubicacionActual,
                    plataforma: plataforma,
                    colorCabello: colorCabello,
                    colorPiel: colorPiel
                )
                await MainActor.run {
                    self.currentUser = remoteUpdated
                    self.needsProfileCompletion = false
                    self.isLoading = false
                }
            } catch {
                await MainActor.run {
                    self.errorMessage = error.localizedDescription
                    self.isLoading = false
                }
            }
        }
    }
    
    func logout() {
        Task {
            await APIService.shared.logout()
            await MainActor.run {
                self.forceLocalLogout(message: nil)
            }
        }
    }
    
    private func forceLocalLogout(message: String?) {
        KeychainHelper.deleteToken()
        self.isAuthenticated = false
        self.needsProfileCompletion = false
        self.currentUser = nil
        self.errorMessage = message
        self.savedBiometricUserName = KeychainHelper.getBiometricUserName()
    }
}
