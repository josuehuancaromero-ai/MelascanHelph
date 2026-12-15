import SwiftUI

struct LoginView: View {
    @EnvironmentObject var authVM: AuthViewModel
    
    private enum FocusedField {
        case email, password
    }
    
    @FocusState private var focusedField: FocusedField?
    @State private var email: String = ""
    @State private var password: String = ""
    @State private var showPassword = false
    
    // Hojas deslizables limpias (sin saturar la pantalla principal)
    @State private var showRegisterSheet = false
    @State private var showOtpSheet = false
    @State private var showForgotPasswordSheet = false
    @State private var showPrivacyPolicy = false
    
    // Configuración de servidor en modo desarrollo
    @State private var showServerConfig = false
    @State private var customServerURL = APIService.shared.baseURL
    
    private let brandTeal = Color(red: 0.043, green: 0.294, blue: 0.357) // #0B4B5B del nuevo logo
    
    var body: some View {
        NavigationStack {
            ScrollView(showsIndicators: false) {
                VStack(spacing: 22) {
                    // 1. Encabezado Minimalista Blanco (a juego con el Splash Screen)
                    VStack(spacing: 12) {
                        Image("MelascanLogo")
                            .resizable()
                            .scaledToFit()
                            .frame(width: 84, height: 84)
                            .shadow(color: brandTeal.opacity(0.14), radius: 14, x: 0, y: 6)
                        
                        Text("Melascan")
                            .font(.system(size: 28, weight: .bold, design: .rounded))
                            .foregroundColor(AppTheme.primaryDark)
                        
                        Text("Dermatología preventiva y monitoreo inteligente")
                            .font(.subheadline)
                            .foregroundColor(.secondary)
                            .multilineTextAlignment(.center)
                    }
                    .padding(.top, 26)
                    .padding(.bottom, 4)
                    
                    // 2. Acceso Rápido de 1 toque con Face ID (pacientes recurrentes)
                    if let savedName = authVM.savedBiometricUserName {
                        Button {
                            Task { await authVM.loginWithFaceID() }
                        } label: {
                            HStack(spacing: 12) {
                                ZStack {
                                    Circle()
                                        .fill(brandTeal.opacity(0.10))
                                        .frame(width: 40, height: 40)
                                    Image(systemName: "faceid")
                                        .font(.system(size: 20, weight: .semibold))
                                        .foregroundColor(brandTeal)
                                }
                                VStack(alignment: .leading, spacing: 2) {
                                    Text("Entrar con Face ID")
                                        .font(.subheadline)
                                        .fontWeight(.bold)
                                        .foregroundColor(AppTheme.primaryDark)
                                    Text("Continuar como \(savedName)")
                                        .font(.caption)
                                        .foregroundColor(.secondary)
                                }
                                Spacer()
                                Image(systemName: "chevron.right")
                                    .font(.caption.weight(.bold))
                                    .foregroundColor(brandTeal)
                            }
                            .padding(.horizontal, 16)
                            .padding(.vertical, 12)
                            .background(Color(red: 0.96, green: 0.98, blue: 0.99))
                            .cornerRadius(16)
                            .overlay(
                                RoundedRectangle(cornerRadius: 16)
                                    .stroke(brandTeal.opacity(0.22), lineWidth: 1.2)
                            )
                        }
                        .buttonStyle(.plain)
                    }
                    
                    // Avisos y errores
                    if let notice = authVM.noticeMessage {
                        HStack(spacing: 8) {
                            Image(systemName: "checkmark.circle.fill")
                            Text(notice)
                                .font(.caption)
                        }
                        .foregroundColor(AppTheme.riskLow)
                        .padding(12)
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .background(AppTheme.riskLow.opacity(0.10))
                        .cornerRadius(12)
                    }
                    
                    if let error = authVM.errorMessage {
                        HStack(spacing: 8) {
                            Image(systemName: "exclamationmark.circle.fill")
                            Text(error)
                                .font(.caption)
                        }
                        .foregroundColor(AppTheme.riskHigh)
                        .padding(12)
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .background(AppTheme.riskHigh.opacity(0.08))
                        .cornerRadius(12)
                    }
                    
                    // 3. Campos minimalistas con borde activo al escribir
                    VStack(spacing: 14) {
                        VStack(alignment: .leading, spacing: 6) {
                            Text("Correo electrónico")
                                .font(.caption)
                                .fontWeight(.semibold)
                                .foregroundColor(.secondary)
                            
                            HStack(spacing: 10) {
                                Image(systemName: "envelope")
                                    .foregroundColor(focusedField == .email ? brandTeal : .secondary)
                                    .frame(width: 20)
                                TextField("tucorreo@ejemplo.com", text: $email)
                                    .keyboardType(.emailAddress)
                                    .textInputAutocapitalization(.never)
                                    .autocorrectionDisabled()
                                    .focused($focusedField, equals: .email)
                            }
                            .padding(15)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(14)
                            .overlay(
                                RoundedRectangle(cornerRadius: 14)
                                    .stroke(
                                        focusedField == .email ? brandTeal : Color.black.opacity(0.08),
                                        lineWidth: focusedField == .email ? 1.6 : 1
                                    )
                            )
                        }
                        
                        VStack(alignment: .leading, spacing: 6) {
                            HStack {
                                Text("Contraseña")
                                    .font(.caption)
                                    .fontWeight(.semibold)
                                    .foregroundColor(.secondary)
                                Spacer()
                                Button("¿Olvidaste tu contraseña?") {
                                    showForgotPasswordSheet = true
                                }
                                .font(.caption)
                                .fontWeight(.semibold)
                                .foregroundColor(brandTeal)
                            }
                            
                            HStack(spacing: 10) {
                                Image(systemName: "lock")
                                    .foregroundColor(focusedField == .password ? brandTeal : .secondary)
                                    .frame(width: 20)
                                if showPassword {
                                    TextField("Tu contraseña", text: $password)
                                        .focused($focusedField, equals: .password)
                                } else {
                                    SecureField("Tu contraseña", text: $password)
                                        .focused($focusedField, equals: .password)
                                }
                                Button {
                                    showPassword.toggle()
                                } label: {
                                    Image(systemName: showPassword ? "eye.slash" : "eye")
                                        .foregroundColor(.secondary)
                                }
                            }
                            .padding(15)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(14)
                            .overlay(
                                RoundedRectangle(cornerRadius: 14)
                                    .stroke(
                                        focusedField == .password ? brandTeal : Color.black.opacity(0.08),
                                        lineWidth: focusedField == .password ? 1.6 : 1
                                    )
                            )
                        }
                        
                        // Botón Principal Iniciar Sesión
                        Button {
                            focusedField = nil
                            Task {
                                await authVM.login(email: email, password: password)
                            }
                        } label: {
                            HStack(spacing: 8) {
                                if authVM.isLoading {
                                    ProgressView().tint(.white)
                                } else {
                                    Text("Iniciar Sesión")
                                        .fontWeight(.bold)
                                }
                            }
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 16)
                            .background(brandTeal)
                            .foregroundColor(.white)
                            .cornerRadius(14)
                            .shadow(color: brandTeal.opacity(0.22), radius: 10, x: 0, y: 4)
                        }
                        .disabled(authVM.isLoading)
                        .padding(.top, 4)
                    }
                    
                    // 4. Separador elegante "o continúa con"
                    HStack(spacing: 12) {
                        Rectangle()
                            .fill(Color.black.opacity(0.08))
                            .frame(height: 1)
                        Text("o continúa con")
                            .font(.caption)
                            .foregroundColor(.secondary)
                        Rectangle()
                            .fill(Color.black.opacity(0.08))
                            .frame(height: 1)
                    }
                    
                    // 5. Botones directos: Google OAuth 2.0 + Código rápido de 6 dígitos
                    VStack(spacing: 12) {
                        Button {
                            focusedField = nil
                            Task { await authVM.signInWithGoogle() }
                        } label: {
                            HStack(spacing: 12) {
                                GoogleBadgeIcon()
                                Text("Continuar con Google")
                                    .font(.subheadline)
                                    .fontWeight(.semibold)
                                    .foregroundColor(.primary)
                            }
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 14)
                            .background(Color.white)
                            .cornerRadius(14)
                            .overlay(
                                RoundedRectangle(cornerRadius: 14)
                                    .stroke(Color.black.opacity(0.14), lineWidth: 1)
                            )
                            .shadow(color: .black.opacity(0.03), radius: 4, x: 0, y: 2)
                        }
                        .buttonStyle(.plain)
                        
                        Button {
                            focusedField = nil
                            showOtpSheet = true
                        } label: {
                            HStack(spacing: 10) {
                                Image(systemName: "number.square.fill")
                                    .font(.system(size: 18))
                                    .foregroundColor(brandTeal)
                                Text("Entrar con código de 6 dígitos al correo")
                                    .font(.subheadline)
                                    .fontWeight(.semibold)
                                    .foregroundColor(AppTheme.primaryDark)
                            }
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 14)
                            .background(Color(red: 0.96, green: 0.98, blue: 0.99))
                            .cornerRadius(14)
                            .overlay(
                                RoundedRectangle(cornerRadius: 14)
                                    .stroke(brandTeal.opacity(0.16), lineWidth: 1)
                            )
                        }
                        .buttonStyle(.plain)
                    }
                    
                    // 6. Enlace limpio para abrir "Crear Cuenta" en hoja separada
                    HStack(spacing: 5) {
                        Text("¿No tienes una cuenta?")
                            .font(.subheadline)
                            .foregroundColor(.secondary)
                        Button("Regístrate") {
                            authVM.errorMessage = nil
                            showRegisterSheet = true
                        }
                        .font(.subheadline)
                        .fontWeight(.bold)
                        .foregroundColor(brandTeal)
                    }
                    .padding(.top, 6)
                    
                    // Pie legal + ícono minimalista de planeta para servidor
                    HStack(spacing: 14) {
                        Button {
                            showPrivacyPolicy = true
                        } label: {
                            Label("Privacidad y Aviso Médico", systemImage: "hand.raised.fill")
                                .font(.caption2)
                                .foregroundColor(.secondary)
                        }
                        
                        #if DEBUG
                        Button {
                            customServerURL = APIService.shared.baseURL
                            showServerConfig = true
                        } label: {
                            Image(systemName: "globe")
                                .font(.system(size: 14, weight: .medium))
                                .foregroundColor(.secondary.opacity(0.75))
                                .frame(width: 30, height: 30)
                                .background(Color.black.opacity(0.04))
                                .clipShape(Circle())
                        }
                        .buttonStyle(.plain)
                        .accessibilityLabel("Configurar servidor")
                        #endif
                    }
                    .padding(.top, 4)
                    .padding(.bottom, 24)
                }
                .padding(.horizontal, 24)
            }
            .background(Color.white.ignoresSafeArea())
            .toolbar(.hidden, for: .navigationBar)
            .sheet(isPresented: $showRegisterSheet) {
                PatientRegisterSheet()
                    .environmentObject(authVM)
            }
            .sheet(isPresented: $showOtpSheet) {
                PatientMagicCodeSheet(initialEmail: email)
                    .environmentObject(authVM)
            }
            .sheet(isPresented: $showForgotPasswordSheet) {
                PatientForgotPasswordSheet(initialEmail: email)
                    .environmentObject(authVM)
            }
            .sheet(isPresented: $showPrivacyPolicy) {
                PrivacyPolicyView()
            }
            .sheet(isPresented: $showServerConfig) {
                PatientServerConfigSheet(customURL: $customServerURL)
            }
        }
    }
}

struct PatientServerConfigSheet: View {
    @Binding var customURL: String
    @ObservedObject private var api = APIService.shared
    @Environment(\.dismiss) private var dismiss
    
    var body: some View {
        NavigationStack {
            List {
                Section("Nueva URL del Servidor") {
                    TextField("https://....trycloudflare.com", text: $customURL)
                        .textInputAutocapitalization(.never)
                        .autocorrectionDisabled()
                        .keyboardType(.URL)
                    
                    Button {
                        api.selectServerURL(customURL)
                        dismiss()
                    } label: {
                        HStack {
                            Image(systemName: "checkmark.circle.fill")
                            Text("Guardar y usar esta URL")
                                .fontWeight(.semibold)
                        }
                        .foregroundColor(AppTheme.primary)
                    }
                }
                
                Section("URLs recientes") {
                    ForEach(api.recentServerURLs, id: \.self) { url in
                        Button {
                            customURL = url
                            api.selectServerURL(url)
                            dismiss()
                        } label: {
                            HStack(spacing: 10) {
                                Image(systemName: url.hasPrefix("https://") ? "lock.shield.fill" : "wifi")
                                    .foregroundColor(url.hasPrefix("https://") ? AppTheme.riskLow : AppTheme.primary)
                                Text(url)
                                    .font(.caption)
                                    .foregroundColor(.primary)
                                    .lineLimit(1)
                                    .truncationMode(.middle)
                                Spacer()
                                if api.baseURL == url {
                                    Image(systemName: "checkmark")
                                        .font(.caption.weight(.bold))
                                        .foregroundColor(AppTheme.primary)
                                }
                            }
                        }
                    }
                }
            }
            .navigationTitle("Servidor")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Cerrar") { dismiss() }
                }
            }
        }
        .presentationDetents([.medium])
    }
}

// MARK: - Emblema Oficial Multicolor "G" de Google

struct GoogleBadgeIcon: View {
    var body: some View {
        ZStack {
            Circle()
                .strokeBorder(
                    AngularGradient(
                        stops: [
                            .init(color: Color(red: 0.26, green: 0.52, blue: 0.96), location: 0.00), // Azul Google
                            .init(color: Color(red: 0.20, green: 0.66, blue: 0.33), location: 0.28), // Verde Google
                            .init(color: Color(red: 0.98, green: 0.74, blue: 0.02), location: 0.55), // Amarillo Google
                            .init(color: Color(red: 0.92, green: 0.26, blue: 0.21), location: 0.80), // Rojo Google
                            .init(color: Color(red: 0.26, green: 0.52, blue: 0.96), location: 1.00)
                        ],
                        center: .center
                    ),
                    lineWidth: 3.2
                )
                .frame(width: 20, height: 20)
            
            Text("G")
                .font(.system(size: 12, weight: .heavy, design: .rounded))
                .foregroundColor(Color(red: 0.26, green: 0.52, blue: 0.96))
        }
    }
}

// MARK: - Hoja Deslizable 1: Crear Cuenta Nueva (Paciente)

struct PatientRegisterSheet: View {
    @EnvironmentObject var authVM: AuthViewModel
    @Environment(\.dismiss) private var dismiss
    
    @State private var name = ""
    @State private var email = ""
    @State private var password = ""
    @State private var confirmPassword = ""
    @State private var showPassword = false
    
    private let brandTeal = Color(red: 0.043, green: 0.294, blue: 0.357)
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    VStack(spacing: 8) {
                        Image("MelascanLogo")
                            .resizable()
                            .scaledToFit()
                            .frame(width: 58, height: 58)
                        Text("Crea tu cuenta en Melascan")
                            .font(.title3)
                            .fontWeight(.bold)
                            .foregroundColor(AppTheme.primaryDark)
                        Text("Regístrate en segundos o continúa directo con tu cuenta de Google.")
                            .font(.caption)
                            .foregroundColor(.secondary)
                            .multilineTextAlignment(.center)
                    }
                    .padding(.top, 8)
                    
                    Button {
                        Task {
                            dismiss()
                            try? await Task.sleep(nanoseconds: 250_000_000)
                            await authVM.signInWithGoogle()
                        }
                    } label: {
                        HStack(spacing: 10) {
                            GoogleBadgeIcon()
                            Text("Registrarme con Google")
                                .font(.subheadline)
                                .fontWeight(.semibold)
                                .foregroundColor(.primary)
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 13)
                        .background(Color.white)
                        .cornerRadius(13)
                        .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.14), lineWidth: 1))
                    }
                    .buttonStyle(.plain)
                    
                    HStack(spacing: 10) {
                        Rectangle().fill(Color.black.opacity(0.08)).frame(height: 1)
                        Text("o con tu correo").font(.caption2).foregroundColor(.secondary)
                        Rectangle().fill(Color.black.opacity(0.08)).frame(height: 1)
                    }
                    
                    if let error = authVM.errorMessage {
                        Text(error)
                            .font(.caption)
                            .foregroundColor(AppTheme.riskHigh)
                            .frame(maxWidth: .infinity, alignment: .leading)
                    }
                    
                    VStack(spacing: 14) {
                        sheetField(title: "Nombre completo", icon: "person", placeholder: "Ej. Josue Huanca", text: $name)
                        sheetField(title: "Correo electrónico", icon: "envelope", placeholder: "correo@ejemplo.com", text: $email, keyboard: .emailAddress, autocap: .never)
                        
                        VStack(alignment: .leading, spacing: 6) {
                            Text("Contraseña (mínimo 6 caracteres)")
                                .font(.caption).fontWeight(.semibold).foregroundColor(.secondary)
                            HStack {
                                Image(systemName: "lock").foregroundColor(.secondary).frame(width: 20)
                                if showPassword {
                                    TextField("Mínimo 6 caracteres", text: $password)
                                } else {
                                    SecureField("Mínimo 6 caracteres", text: $password)
                                }
                                Button { showPassword.toggle() } label: {
                                    Image(systemName: showPassword ? "eye.slash" : "eye").foregroundColor(.secondary)
                                }
                            }
                            .padding(14)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(13)
                            .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.08), lineWidth: 1))
                        }
                        
                        VStack(alignment: .leading, spacing: 6) {
                            Text("Confirmar contraseña")
                                .font(.caption).fontWeight(.semibold).foregroundColor(.secondary)
                            HStack {
                                Image(systemName: "checkmark.shield").foregroundColor(.secondary).frame(width: 20)
                                SecureField("Repite tu contraseña", text: $confirmPassword)
                            }
                            .padding(14)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(13)
                            .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.08), lineWidth: 1))
                        }
                    }
                    
                    Button {
                        Task {
                            let ok = await authVM.register(
                                name: name,
                                email: email,
                                password: password,
                                confirmPassword: confirmPassword
                            )
                            if ok { dismiss() }
                        }
                    } label: {
                        HStack {
                            if authVM.isLoading {
                                ProgressView().tint(.white)
                            } else {
                                Text("Crear Cuenta y Continuar")
                                    .fontWeight(.bold)
                            }
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 16)
                        .background(brandTeal)
                        .foregroundColor(.white)
                        .cornerRadius(14)
                    }
                    .disabled(authVM.isLoading)
                }
                .padding(22)
            }
            .background(Color.white)
            .navigationTitle("Crear Cuenta")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Cerrar") { dismiss() }
                }
            }
        }
    }
    
    private func sheetField(
        title: String,
        icon: String,
        placeholder: String,
        text: Binding<String>,
        keyboard: UIKeyboardType = .default,
        autocap: TextInputAutocapitalization = .words
    ) -> some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(title).font(.caption).fontWeight(.semibold).foregroundColor(.secondary)
            HStack {
                Image(systemName: icon).foregroundColor(.secondary).frame(width: 20)
                TextField(placeholder, text: text)
                    .keyboardType(keyboard)
                    .textInputAutocapitalization(autocap)
                    .autocorrectionDisabled()
            }
            .padding(14)
            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
            .cornerRadius(13)
            .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.08), lineWidth: 1))
        }
    }
}

// MARK: - Hoja Deslizable 2: Acceso sin contraseña con Código de 6 Dígitos (Magic Code / OTP)

struct PatientMagicCodeSheet: View {
    @EnvironmentObject var authVM: AuthViewModel
    @Environment(\.dismiss) private var dismiss
    
    let initialEmail: String
    @State private var email = ""
    @State private var code = ""
    @State private var stepSent = false
    @State private var isBusy = false
    @State private var feedback: String?
    @State private var isError = false
    @State private var devCodeHint: String?
    
    private let brandTeal = Color(red: 0.043, green: 0.294, blue: 0.357)
    
    var body: some View {
        NavigationStack {
            VStack(spacing: 18) {
                Image(systemName: "envelope.badge.shield.half.filled")
                    .font(.system(size: 42))
                    .foregroundColor(brandTeal)
                    .padding(.top, 12)
                
                Text("Acceso rápido sin contraseña")
                    .font(.title3)
                    .fontWeight(.bold)
                    .foregroundColor(AppTheme.primaryDark)
                
                Text(stepSent ? "Ingresa el código de 6 dígitos que enviamos a \(email)." : "Te enviaremos un código único de 6 dígitos a tu correo para entrar al instante.")
                    .font(.subheadline)
                    .foregroundColor(.secondary)
                    .multilineTextAlignment(.center)
                
                if let devCodeHint {
                    Text("Código local de prueba: \(devCodeHint)")
                        .font(.caption)
                        .fontWeight(.bold)
                        .padding(.horizontal, 12)
                        .padding(.vertical, 6)
                        .background(brandTeal.opacity(0.12))
                        .foregroundColor(brandTeal)
                        .clipShape(Capsule())
                }
                
                if let feedback {
                    Text(feedback)
                        .font(.caption)
                        .foregroundColor(isError ? AppTheme.riskHigh : AppTheme.riskLow)
                        .multilineTextAlignment(.center)
                }
                
                if !stepSent {
                    TextField("tucorreo@ejemplo.com", text: $email)
                        .keyboardType(.emailAddress)
                        .textInputAutocapitalization(.never)
                        .autocorrectionDisabled()
                        .padding(15)
                        .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                        .cornerRadius(14)
                        .overlay(RoundedRectangle(cornerRadius: 14).stroke(Color.black.opacity(0.1), lineWidth: 1))
                    
                    Button {
                        isBusy = true
                        Task {
                            let res = await authVM.sendOtpCode(email: email)
                            await MainActor.run {
                                isBusy = false
                                isError = !res.ok
                                feedback = res.message
                                devCodeHint = res.devCode
                                if res.ok { stepSent = true }
                            }
                        }
                    } label: {
                        HStack {
                            if isBusy { ProgressView().tint(.white) }
                            else { Text("Enviar código de 6 dígitos").fontWeight(.bold) }
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 15)
                        .background(brandTeal)
                        .foregroundColor(.white)
                        .cornerRadius(14)
                    }
                    .disabled(isBusy)
                } else {
                    TextField("000000", text: $code)
                        .keyboardType(.numberPad)
                        .font(.system(size: 26, weight: .bold, design: .monospaced))
                        .multilineTextAlignment(.center)
                        .padding(15)
                        .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                        .cornerRadius(14)
                        .overlay(RoundedRectangle(cornerRadius: 14).stroke(brandTeal.opacity(0.4), lineWidth: 1.4))
                    
                    Button {
                        isBusy = true
                        Task {
                            let res = await authVM.verifyOtpCode(email: email, code: code)
                            await MainActor.run {
                                isBusy = false
                                if res.ok {
                                    dismiss()
                                } else {
                                    isError = true
                                    feedback = res.error
                                }
                            }
                        }
                    } label: {
                        HStack {
                            if isBusy { ProgressView().tint(.white) }
                            else { Text("Verificar y Entrar").fontWeight(.bold) }
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 15)
                        .background(brandTeal)
                        .foregroundColor(.white)
                        .cornerRadius(14)
                    }
                    .disabled(isBusy)
                    
                    Button("Cambiar correo o reenviar código") {
                        stepSent = false
                        code = ""
                        devCodeHint = nil
                    }
                    .font(.caption)
                    .foregroundColor(brandTeal)
                }
                
                Spacer()
            }
            .padding(24)
            .background(Color.white)
            .navigationTitle("Código de Acceso")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Cerrar") { dismiss() }
                }
            }
            .onAppear {
                if !initialEmail.isEmpty { email = initialEmail }
            }
        }
        .presentationDetents([.medium, .large])
    }
}

// MARK: - Hoja Deslizable 3: ¿Olvidaste tu contraseña?

struct PatientForgotPasswordSheet: View {
    @EnvironmentObject var authVM: AuthViewModel
    @Environment(\.dismiss) private var dismiss
    
    let initialEmail: String
    @State private var email = ""
    @State private var code = ""
    @State private var newPassword = ""
    @State private var confirmPassword = ""
    @State private var stepSent = false
    @State private var isBusy = false
    @State private var feedback: String?
    @State private var isError = false
    @State private var devCodeHint: String?
    
    private let brandTeal = Color(red: 0.043, green: 0.294, blue: 0.357)
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 16) {
                    Image(systemName: "key.radiowaves.forward.fill")
                        .font(.system(size: 40))
                        .foregroundColor(brandTeal)
                        .padding(.top, 10)
                    
                    Text("Recuperar contraseña")
                        .font(.title3)
                        .fontWeight(.bold)
                        .foregroundColor(AppTheme.primaryDark)
                    
                    Text(stepSent ? "Ingresa el código de 6 dígitos enviado a tu correo y define tu nueva contraseña." : "Te enviaremos un código de verificación de 6 dígitos para restablecer tu clave.")
                        .font(.subheadline)
                        .foregroundColor(.secondary)
                        .multilineTextAlignment(.center)
                    
                    if let devCodeHint {
                        Text("Código local de prueba: \(devCodeHint)")
                            .font(.caption)
                            .fontWeight(.bold)
                            .padding(.horizontal, 12)
                            .padding(.vertical, 6)
                            .background(brandTeal.opacity(0.12))
                            .foregroundColor(brandTeal)
                            .clipShape(Capsule())
                    }
                    
                    if let feedback {
                        Text(feedback)
                            .font(.caption)
                            .foregroundColor(isError ? AppTheme.riskHigh : AppTheme.riskLow)
                            .multilineTextAlignment(.center)
                    }
                    
                    if !stepSent {
                        TextField("tucorreo@ejemplo.com", text: $email)
                            .keyboardType(.emailAddress)
                            .textInputAutocapitalization(.never)
                            .autocorrectionDisabled()
                            .padding(15)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(14)
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(Color.black.opacity(0.1), lineWidth: 1))
                        
                        Button {
                            isBusy = true
                            Task {
                                let res = await authVM.sendPasswordReset(email: email)
                                await MainActor.run {
                                    isBusy = false
                                    isError = !res.ok
                                    feedback = res.message
                                    devCodeHint = res.devCode
                                    if res.ok { stepSent = true }
                                }
                            }
                        } label: {
                            HStack {
                                if isBusy { ProgressView().tint(.white) }
                                else { Text("Enviar código de recuperación").fontWeight(.bold) }
                            }
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 15)
                            .background(brandTeal)
                            .foregroundColor(.white)
                            .cornerRadius(14)
                        }
                        .disabled(isBusy)
                    } else {
                        TextField("Código de 6 dígitos", text: $code)
                            .keyboardType(.numberPad)
                            .font(.system(size: 20, weight: .bold, design: .monospaced))
                            .multilineTextAlignment(.center)
                            .padding(14)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(13)
                            .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.1), lineWidth: 1))
                        
                        SecureField("Nueva contraseña (mín. 6 caracteres)", text: $newPassword)
                            .padding(14)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(13)
                            .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.1), lineWidth: 1))
                        
                        SecureField("Confirmar nueva contraseña", text: $confirmPassword)
                            .padding(14)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(13)
                            .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.1), lineWidth: 1))
                        
                        Button {
                            isBusy = true
                            Task {
                                let res = await authVM.confirmPasswordReset(
                                    email: email,
                                    code: code,
                                    newPassword: newPassword,
                                    confirmPassword: confirmPassword
                                )
                                await MainActor.run {
                                    isBusy = false
                                    isError = !res.ok
                                    feedback = res.message
                                    if res.ok { dismiss() }
                                }
                            }
                        } label: {
                            HStack {
                                if isBusy { ProgressView().tint(.white) }
                                else { Text("Guardar nueva contraseña").fontWeight(.bold) }
                            }
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 15)
                            .background(brandTeal)
                            .foregroundColor(.white)
                            .cornerRadius(14)
                        }
                        .disabled(isBusy)
                    }
                }
                .padding(24)
            }
            .background(Color.white)
            .navigationTitle("Recuperar Clave")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Cerrar") { dismiss() }
                }
            }
            .onAppear {
                if !initialEmail.isEmpty { email = initialEmail }
            }
        }
        .presentationDetents([.medium, .large])
    }
}

// MARK: - Formulario "Queremos conocer más de ti" (Completar / Editar Perfil con Fototipos Visuales)

struct CompleteProfileView: View {
    @EnvironmentObject var authVM: AuthViewModel
    var isEditingExisting: Bool = false
    var onComplete: (() -> Void)? = nil
    
    @State private var nombreCompleto: String = ""
    @State private var edadTexto: String = "25"
    @State private var dondeNacio: String = ""
    @State private var ubicacionActual: String = ""
    @State private var plataforma: String = "WhatsApp / Redes Sociales"
    @State private var colorCabello: String = "Negro"
    @State private var colorPiel: String = "Trigueña"
    
    let plataformas = [
        "WhatsApp / Redes Sociales",
        "Un amigo",
        "Publicidad"
    ]
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 20) {
                    VStack(spacing: 6) {
                        Text("Queremos conocer más de ti")
                            .font(.title3)
                            .fontWeight(.bold)
                            .foregroundColor(.white)
                        Text("Datos necesarios para el análisis de riesgo contextual")
                            .font(.caption)
                            .foregroundColor(.white.opacity(0.9))
                            .multilineTextAlignment(.center)
                    }
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 20)
                    .padding(.horizontal)
                    .background(AppTheme.heroGradient)
                    .cornerRadius(18)
                    .shadow(color: AppTheme.primary.opacity(0.25), radius: 8, x: 0, y: 4)
                    
                    VStack(alignment: .leading, spacing: 14) {
                        VStack(alignment: .leading, spacing: 6) {
                            Text("Nombre Completo")
                                .font(.subheadline)
                                .fontWeight(.semibold)
                            TextField("Ej. Josue Huanca", text: $nombreCompleto)
                                .padding(12)
                                .background(Color(UIColor.tertiarySystemFill))
                                .cornerRadius(10)
                        }
                        
                        VStack(alignment: .leading, spacing: 6) {
                            Text("Ubicación Actual (Cochabamba)")
                                .font(.subheadline)
                                .fontWeight(.semibold)
                            TextField("Ej. Zona Norte / OTB Las Cuadras", text: $ubicacionActual)
                                .padding(12)
                                .background(Color(UIColor.tertiarySystemFill))
                                .cornerRadius(10)
                        }
                        
                        VStack(alignment: .leading, spacing: 6) {
                            Text("¿Mediante qué plataforma nos conoció?")
                                .font(.subheadline)
                                .fontWeight(.semibold)
                            Picker("Plataforma", selection: $plataforma) {
                                ForEach(plataformas, id: \.self) {
                                    Text($0).tag($0)
                                }
                            }
                            .pickerStyle(.menu)
                            .frame(maxWidth: .infinity, alignment: .leading)
                            .padding(8)
                            .background(Color(UIColor.tertiarySystemFill))
                            .cornerRadius(10)
                        }
                    }
                    .padding()
                    .background(AppTheme.cardBackground)
                    .cornerRadius(16)
                    
                    VStack(alignment: .leading, spacing: 12) {
                        PhototypeGridSelector(
                            title: "Color de Cabello",
                            options: PhototypeCatalog.hairColors,
                            selection: $colorCabello,
                            isSkinTone: false
                        )
                    }
                    .padding()
                    .background(AppTheme.cardBackground)
                    .cornerRadius(16)
                    
                    VStack(alignment: .leading, spacing: 12) {
                        PhototypeGridSelector(
                            title: "Tono de Piel (Fototipo de Fitzpatrick)",
                            options: PhototypeCatalog.skinTones,
                            selection: $colorPiel,
                            isSkinTone: true
                        )
                    }
                    .padding()
                    .background(AppTheme.cardBackground)
                    .cornerRadius(16)
                    
                    Button {
                        let finalName = nombreCompleto.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty
                            ? (authVM.currentUser?.name ?? "Paciente")
                            : nombreCompleto
                        let finalEdad = Int(edadTexto) ?? 25
                        let finalNacio = dondeNacio.isEmpty ? "Cochabamba, Bolivia" : dondeNacio
                        let finalUbicacion = ubicacionActual.isEmpty ? "Cochabamba" : ubicacionActual
                        
                        authVM.saveProfile(
                            nombreCompleto: finalName,
                            edad: finalEdad,
                            dondeNacio: finalNacio,
                            ubicacionActual: finalUbicacion,
                            plataforma: plataforma,
                            colorCabello: colorCabello,
                            colorPiel: colorPiel
                        )
                        onComplete?()
                    } label: {
                        Text(isEditingExisting ? "GUARDAR CAMBIOS" : "FINALIZAR Y ENTRAR AL PANEL")
                            .fontWeight(.bold)
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 16)
                            .background(AppTheme.heroGradient)
                            .foregroundColor(.white)
                            .cornerRadius(14)
                            .shadow(color: AppTheme.primary.opacity(0.28), radius: 8, x: 0, y: 4)
                    }
                }
                .padding()
            }
            .background(AppTheme.background)
            .navigationTitle(isEditingExisting ? "Editar Perfil" : "Completar Perfil")
            .navigationBarTitleDisplayMode(.inline)
            .onAppear {
                if let user = authVM.currentUser {
                    nombreCompleto = user.perfil?.nombreCompleto ?? user.name
                    if let p = user.perfil {
                        edadTexto = "\(p.edad)"
                        dondeNacio = p.dondeNacio
                        ubicacionActual = p.ubicacionActual
                        plataforma = p.plataforma
                        colorCabello = p.colorCabello
                        colorPiel = p.colorPiel
                    }
                }
            }
        }
    }
}
