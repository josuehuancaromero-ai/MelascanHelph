import Foundation

class AdminPortalViewModel: ObservableObject {
    // Auth y Seguridad Biométrica
    @Published var isAuthenticated: Bool = false
    @Published var isBiometricUnlocked: Bool = true
    @Published var biometricLockEnabled: Bool {
        didSet {
            UserDefaults.standard.set(biometricLockEnabled, forKey: "melascan_admin_biometric_lock")
        }
    }
    @Published var currentAdmin: AdminUser?
    @Published var authError: String?
    @Published var isLoading: Bool = false
    
    // Navegación
    @Published var selectedTab: Int = 0
    @Published var statusBanner: String?
    @Published var bannerIsError: Bool = false
    
    // Datos del Portal Administrativo
    @Published var stats = AdminSystemStats(
        pendingDoctors: 0,
        approvedDoctors: 0,
        rejectedDoctors: 0,
        totalPatients: 0,
        totalEvaluations: 0,
        totalAppointments: 0
    )
    @Published var pendingDoctors: [DoctorRequestItem] = []
    @Published var approvedDoctors: [DoctorRequestItem] = []
    @Published var rejectedDoctors: [DoctorRequestItem] = []
    @Published var patients: [AdminPatientSummary] = []
    
    private let cachedAdminKey = "melascan_admin_profile_cache_v2"
    
    init() {
        self.biometricLockEnabled = UserDefaults.standard.bool(forKey: "melascan_admin_biometric_lock")
        
        NotificationCenter.default.addObserver(
            forName: NSNotification.Name("AdminSessionExpired"),
            object: nil,
            queue: .main
        ) { [weak self] _ in
            self?.forceLogout(error: "Tu sesión administrativa expiró. Inicia sesión nuevamente.")
        }
        
        if KeychainHelper.getToken() != nil,
           let data = UserDefaults.standard.data(forKey: cachedAdminKey),
           let admin = try? JSONDecoder().decode(AdminUser.self, from: data) {
            self.currentAdmin = admin
            self.isAuthenticated = true
            self.isBiometricUnlocked = !self.biometricLockEnabled
            Task {
                await refreshOverview()
                if self.biometricLockEnabled {
                    await unlockWithBiometrics()
                }
            }
        }
    }
    
    func unlockWithBiometrics() async {
        let ok = await BiometricAuthService.authenticate(reason: "Verifica tu identidad para acceder al Panel Administrativo")
        await MainActor.run {
            self.isBiometricUnlocked = ok
        }
    }
    
    // MARK: - Autenticación Administrativa (100% Servidor + Keychain)
    
    func login(email: String, password: String) async {
        await MainActor.run {
            isLoading = true
            authError = nil
        }
        
        let trimmedEmail = email.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmedEmail.isEmpty, !password.isEmpty else {
            await MainActor.run {
                authError = "Ingresa tu correo electrónico y contraseña administrativa."
                isLoading = false
            }
            return
        }
        
        do {
            let data = try await AdminAPIService.shared.request(
                path: "/api/v1/mobile/admin/login",
                method: "POST",
                body: ["email": trimmedEmail, "password": password],
                requiresAuth: false
            )
            let decoded = try JSONDecoder().decode(AdminLoginResponse.self, from: data)
            if let token = decoded.token {
                KeychainHelper.saveToken(token)
            }
            if let encoded = try? JSONEncoder().encode(decoded.data) {
                UserDefaults.standard.set(encoded, forKey: cachedAdminKey)
            }
            await MainActor.run {
                self.currentAdmin = decoded.data
                self.isAuthenticated = true
                self.isBiometricUnlocked = true
                self.isLoading = false
            }
            await refreshOverview()
        } catch {
            await MainActor.run {
                self.authError = error.localizedDescription
                self.isLoading = false
            }
        }
    }
    
    func logout() {
        Task {
            _ = try? await AdminAPIService.shared.request(path: "/api/v1/mobile/admin/logout", method: "POST", body: [:])
            await MainActor.run {
                self.forceLogout(error: nil)
            }
        }
    }
    
    private func forceLogout(error: String?) {
        KeychainHelper.deleteToken()
        UserDefaults.standard.removeObject(forKey: cachedAdminKey)
        isAuthenticated = false
        currentAdmin = nil
        selectedTab = 0
        statusBanner = nil
        authError = error
    }
    
    // MARK: - Carga de Solicitudes y Resumen desde Base de Datos
    
    func refreshOverview() async {
        await MainActor.run { isLoading = true }
        do {
            let data = try await AdminAPIService.shared.request(path: "/api/v1/mobile/admin/overview")
            let decoded = try JSONDecoder().decode(AdminOverviewResponse.self, from: data)
            await MainActor.run {
                self.stats = decoded.data.stats
                self.pendingDoctors = decoded.data.pendingDoctors
                self.approvedDoctors = decoded.data.approvedDoctors
                self.rejectedDoctors = decoded.data.rejectedDoctors
                self.patients = decoded.data.patients
                self.isLoading = false
            }
        } catch {
            await MainActor.run {
                self.bannerIsError = true
                self.statusBanner = error.localizedDescription
                self.isLoading = false
            }
        }
    }
    
    // MARK: - Autorización / Rechazo de Solicitudes de Médicos
    
    func approveDoctor(_ doctor: DoctorRequestItem) async {
        await MainActor.run { isLoading = true }
        do {
            let data = try await AdminAPIService.shared.request(
                path: "/api/v1/mobile/admin/doctors/\(doctor.id)/approve",
                method: "POST",
                body: [:]
            )
            let resp = try? JSONDecoder().decode(AdminActionResponse.self, from: data)
            await refreshOverview()
            await MainActor.run {
                self.bannerIsError = false
                self.statusBanner = resp?.message ?? "La cuenta de \(doctor.name) fue autorizada y activada."
                self.isLoading = false
            }
        } catch {
            await MainActor.run {
                self.bannerIsError = true
                self.statusBanner = error.localizedDescription
                self.isLoading = false
            }
        }
    }
    
    func rejectDoctor(_ doctor: DoctorRequestItem) async {
        await MainActor.run { isLoading = true }
        do {
            let data = try await AdminAPIService.shared.request(
                path: "/api/v1/mobile/admin/doctors/\(doctor.id)/reject",
                method: "POST",
                body: [:]
            )
            let resp = try? JSONDecoder().decode(AdminActionResponse.self, from: data)
            await refreshOverview()
            await MainActor.run {
                self.bannerIsError = false
                self.statusBanner = resp?.message ?? "La solicitud de \(doctor.name) fue rechazada."
                self.isLoading = false
            }
        } catch {
            await MainActor.run {
                self.bannerIsError = true
                self.statusBanner = error.localizedDescription
                self.isLoading = false
            }
        }
    }
    
    func moveToPending(_ doctor: DoctorRequestItem) async {
        await MainActor.run { isLoading = true }
        do {
            let data = try await AdminAPIService.shared.request(
                path: "/api/v1/mobile/admin/doctors/\(doctor.id)/pending",
                method: "POST",
                body: [:]
            )
            let resp = try? JSONDecoder().decode(AdminActionResponse.self, from: data)
            await refreshOverview()
            await MainActor.run {
                self.bannerIsError = false
                self.statusBanner = resp?.message ?? "La cuenta de \(doctor.name) volvió a estado pendiente."
                self.isLoading = false
            }
        } catch {
            await MainActor.run {
                self.bannerIsError = true
                self.statusBanner = error.localizedDescription
                self.isLoading = false
            }
        }
    }
}
