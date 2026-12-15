import SwiftUI

struct SpecialistAuthView: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
    
    private enum FocusedField {
        case email, password
    }
    
    @FocusState private var focusedField: FocusedField?
    @State private var email = ""
    @State private var password = ""
    @State private var showPassword = false
    
    // Hojas deslizables limpias
    @State private var showRegisterSheet = false
    @State private var showOtpSheet = false
    @State private var showForgotPasswordSheet = false
    @State private var showPrivacyPolicy = false
    
    // Configuración de servidor en modo desarrollo
    @State private var showServerConfig = false
    @State private var customServerURL = DoctorAPIService.shared.baseURL
    
    private let brandTeal = Color(red: 0.043, green: 0.294, blue: 0.357) // #0B4B5B
    
    var body: some View {
        NavigationStack {
            ScrollView(showsIndicators: false) {
                VStack(spacing: 22) {
                    // 1. Encabezado Minimalista Blanco (a juego con el Splash Screen)
                    VStack(spacing: 10) {
                        Image("MelascanLogo")
                            .resizable()
                            .scaledToFit()
                            .frame(width: 82, height: 82)
                            .shadow(color: brandTeal.opacity(0.14), radius: 14, x: 0, y: 6)
                        
                        Text("PORTAL DEL ESPECIALISTA")
                            .font(.caption2)
                            .fontWeight(.bold)
                            .tracking(1.4)
                            .foregroundColor(brandTeal)
                            .padding(.top, 2)
                        
                        Text("Melascan Médico")
                            .font(.system(size: 26, weight: .bold, design: .rounded))
                            .foregroundColor(DoctorTheme.ink)
                    }
                    .padding(.top, 24)
                    .padding(.bottom, 2)
                    
                    // 2. Acceso Rápido de 1 toque con Face ID (médicos frecuentes)
                    if let savedDocName = vm.savedBiometricDoctorName {
                        Button {
                            Task { await vm.loginWithQuickFaceID() }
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
                                        .foregroundColor(DoctorTheme.ink)
                                    Text("Continuar como \(savedDocName)")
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
                    
                    // Avisos, Estado en Vivo y Errores
                    if let grantedEmail = vm.approvalJustGrantedEmail {
                        VStack(alignment: .leading, spacing: 10) {
                            HStack(alignment: .top, spacing: 10) {
                                Image(systemName: "checkmark.seal.fill")
                                    .font(.title3)
                                    .foregroundColor(DoctorTheme.statusFinished)
                                VStack(alignment: .leading, spacing: 3) {
                                    Text("¡Cuenta Autorizada!")
                                        .font(.subheadline)
                                        .fontWeight(.bold)
                                        .foregroundColor(DoctorTheme.ink)
                                    Text("El Administrador aprobó tu solicitud (\(grantedEmail)). También enviamos confirmación a tu correo.")
                                        .font(.caption)
                                        .foregroundColor(.secondary)
                                }
                            }
                            
                            if vm.canAutoEnterAfterApproval {
                                Button {
                                    Task { await vm.enterImmediatelyAfterApproval() }
                                } label: {
                                    HStack(spacing: 6) {
                                        Image(systemName: "arrow.right.circle.fill")
                                        Text("Entrar ahora al Portal Médico")
                                            .fontWeight(.bold)
                                    }
                                    .font(.caption)
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 10)
                                    .background(DoctorTheme.statusFinished)
                                    .foregroundColor(.white)
                                    .cornerRadius(10)
                                }
                                .buttonStyle(.plain)
                            }
                        }
                        .padding(14)
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .background(DoctorTheme.statusFinished.opacity(0.10))
                        .cornerRadius(14)
                        .overlay(
                            RoundedRectangle(cornerRadius: 14)
                                .stroke(DoctorTheme.statusFinished.opacity(0.35), lineWidth: 1)
                        )
                        .onAppear {
                            email = grantedEmail
                        }
                    } else if let notice = vm.authNotice {
                        VStack(alignment: .leading, spacing: 8) {
                            HStack(alignment: .top, spacing: 10) {
                                Image(systemName: "info.circle.fill")
                                    .foregroundColor(brandTeal)
                                Text(notice)
                                    .font(.caption)
                                    .foregroundColor(DoctorTheme.ink)
                            }
                            if vm.pendingApprovalEmail != nil {
                                HStack(spacing: 8) {
                                    ProgressView()
                                        .scaleEffect(0.75)
                                    Text("Esperando aprobación en tiempo real...")
                                        .font(.caption2)
                                        .fontWeight(.semibold)
                                        .foregroundColor(brandTeal)
                                }
                                .padding(.leading, 26)
                            }
                        }
                        .padding(13)
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .background(DoctorTheme.primaryLight)
                        .cornerRadius(13)
                    }
                    
                    if let error = vm.authError {
                        HStack(alignment: .top, spacing: 10) {
                            Image(systemName: "exclamationmark.circle.fill")
                                .foregroundColor(DoctorTheme.statusCancelled)
                            Text(error)
                                .font(.caption)
                                .foregroundColor(DoctorTheme.statusCancelled)
                        }
                        .padding(13)
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .background(DoctorTheme.statusCancelled.opacity(0.08))
                        .cornerRadius(13)
                    }
                    
                    // 3. Campos minimalistas con borde activo
                    VStack(spacing: 14) {
                        VStack(alignment: .leading, spacing: 6) {
                            Text("Correo profesional")
                                .font(.caption)
                                .fontWeight(.semibold)
                                .foregroundColor(.secondary)
                            
                            HStack(spacing: 10) {
                                Image(systemName: "envelope")
                                    .foregroundColor(focusedField == .email ? brandTeal : .secondary)
                                    .frame(width: 20)
                                TextField("medico@clinica.com", text: $email)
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
                        
                        Button {
                            focusedField = nil
                            Task { await vm.login(email: email, password: password) }
                        } label: {
                            HStack(spacing: 8) {
                                if vm.isLoading {
                                    ProgressView().tint(.white)
                                } else {
                                    Image(systemName: "stethoscope")
                                    Text("Ingresar al Portal Médico")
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
                        .disabled(vm.isLoading)
                        .padding(.top, 4)
                    }
                    
                    // 4. Separador elegante "o continúa con"
                    HStack(spacing: 12) {
                        Rectangle().fill(Color.black.opacity(0.08)).frame(height: 1)
                        Text("o continúa con").font(.caption).foregroundColor(.secondary)
                        Rectangle().fill(Color.black.opacity(0.08)).frame(height: 1)
                    }
                    
                    // 5. Botones directos: Google OAuth 2.0 + Código rápido de 6 dígitos
                    VStack(spacing: 12) {
                        Button {
                            focusedField = nil
                            Task {
                                let shouldOpenRegister = await vm.signInWithGoogle()
                                if shouldOpenRegister {
                                    showRegisterSheet = true
                                }
                            }
                        } label: {
                            HStack(spacing: 12) {
                                DoctorGoogleBadgeIcon()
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
                                    .foregroundColor(DoctorTheme.ink)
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
                    
                    // 6. Enlace limpio para abrir "Solicitar acceso especialista" en hoja separada
                    HStack(spacing: 5) {
                        Text("¿Eres nuevo especialista?")
                            .font(.subheadline)
                            .foregroundColor(.secondary)
                        Button("Solicitar acceso") {
                            vm.authError = nil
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
                            Label("Privacidad y Uso Clínico", systemImage: "hand.raised.fill")
                                .font(.caption2)
                                .foregroundColor(.secondary)
                        }
                        
                        #if DEBUG
                        Button {
                            customServerURL = DoctorAPIService.shared.baseURL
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
                SpecialistRegisterSheet(
                    prefilledEmail: vm.pendingGoogleRegisterEmail ?? "",
                    prefilledName: vm.pendingGoogleRegisterName ?? ""
                )
                .environmentObject(vm)
            }
            .sheet(isPresented: $showOtpSheet) {
                SpecialistMagicCodeSheet(initialEmail: email)
                    .environmentObject(vm)
            }
            .sheet(isPresented: $showForgotPasswordSheet) {
                SpecialistForgotPasswordSheet(initialEmail: email)
                    .environmentObject(vm)
            }
            .sheet(isPresented: $showPrivacyPolicy) {
                PrivacyPolicyView()
            }
            .sheet(isPresented: $showServerConfig) {
                DoctorServerConfigSheet(customURL: $customServerURL)
            }
        }
    }
}

struct DoctorServerConfigSheet: View {
    @Binding var customURL: String
    @ObservedObject private var api = DoctorAPIService.shared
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
                        .foregroundColor(DoctorTheme.primary)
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
                                    .foregroundColor(url.hasPrefix("https://") ? DoctorTheme.statusFinished : DoctorTheme.primary)
                                Text(url)
                                    .font(.caption)
                                    .foregroundColor(.primary)
                                    .lineLimit(1)
                                    .truncationMode(.middle)
                                Spacer()
                                if api.baseURL == url {
                                    Image(systemName: "checkmark")
                                        .font(.caption.weight(.bold))
                                        .foregroundColor(DoctorTheme.primary)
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

// MARK: - Emblema Multicolor "G" de Google

struct DoctorGoogleBadgeIcon: View {
    var body: some View {
        ZStack {
            Circle()
                .strokeBorder(
                    AngularGradient(
                        stops: [
                            .init(color: Color(red: 0.26, green: 0.52, blue: 0.96), location: 0.00),
                            .init(color: Color(red: 0.20, green: 0.66, blue: 0.33), location: 0.28),
                            .init(color: Color(red: 0.98, green: 0.74, blue: 0.02), location: 0.55),
                            .init(color: Color(red: 0.92, green: 0.26, blue: 0.21), location: 0.80),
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

// MARK: - Hoja Deslizable 1: Registro Profesional de Especialista

struct SpecialistRegisterSheet: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
    @Environment(\.dismiss) private var dismiss
    
    let prefilledEmail: String
    let prefilledName: String
    
    @State private var name = ""
    @State private var email = ""
    @State private var licenseNumber = ""
    @State private var specialty = "Dermatología clínica"
    @State private var phone = ""
    @State private var password = ""
    @State private var confirmPassword = ""
    
    private let specialtyOptions = [
        "Dermatología clínica",
        "Dermatología quirúrgica",
        "Dermatología estética o cosmética"
    ]
    
    private let brandTeal = Color(red: 0.043, green: 0.294, blue: 0.357)
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 16) {
                    VStack(spacing: 8) {
                        Image("MelascanLogo")
                            .resizable()
                            .scaledToFit()
                            .frame(width: 56, height: 56)
                        Text("Solicitud de Cuenta Especialista")
                            .font(.title3)
                            .fontWeight(.bold)
                            .foregroundColor(DoctorTheme.ink)
                        Text("Requiere verificación de matrícula por el Administrador.")
                            .font(.caption)
                            .foregroundColor(.secondary)
                            .multilineTextAlignment(.center)
                    }
                    .padding(.top, 6)
                    
                    if let error = vm.authError {
                        Text(error)
                            .font(.caption)
                            .foregroundColor(DoctorTheme.statusCancelled)
                            .frame(maxWidth: .infinity, alignment: .leading)
                    }
                    
                    docField("Nombre completo", placeholder: "Ej. Dra. Valentina Morales", text: $name)
                    docField("Correo profesional", placeholder: "especialista@clinica.com", text: $email, keyboard: .emailAddress, autocap: .never)
                    docField("Matrícula profesional (CMP)", placeholder: "Ej. CMP-70412", text: $licenseNumber, autocap: .characters)
                    
                    VStack(alignment: .leading, spacing: 6) {
                        Text("Especialidad")
                            .font(.caption).fontWeight(.semibold).foregroundColor(.secondary)
                        Picker("Especialidad", selection: $specialty) {
                            ForEach(specialtyOptions, id: \.self) { opt in
                                Text(opt).tag(opt)
                            }
                        }
                        .pickerStyle(.menu)
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .padding(10)
                        .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                        .cornerRadius(13)
                        .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.08), lineWidth: 1))
                    }
                    docField("Teléfono profesional (opcional)", placeholder: "+591 70000000", text: $phone, keyboard: .phonePad)
                    
                    VStack(alignment: .leading, spacing: 6) {
                        Text("Contraseña (mínimo 8 caracteres)")
                            .font(.caption).fontWeight(.semibold).foregroundColor(.secondary)
                        SecureField("Mínimo 8 caracteres", text: $password)
                            .padding(14)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(13)
                            .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.08), lineWidth: 1))
                    }
                    
                    VStack(alignment: .leading, spacing: 6) {
                        Text("Confirmar contraseña")
                            .font(.caption).fontWeight(.semibold).foregroundColor(.secondary)
                        SecureField("Repite la contraseña", text: $confirmPassword)
                            .padding(14)
                            .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                            .cornerRadius(13)
                            .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.08), lineWidth: 1))
                    }
                    
                    HStack(alignment: .top, spacing: 10) {
                        Image(systemName: "shield.lefthalf.filled.badge.checkmark")
                            .foregroundColor(brandTeal)
                        Text("Tu solicitud será revisada por el Administrador de Melascan antes de habilitar el acceso a expedientes clínicos.")
                            .font(.caption)
                            .foregroundColor(.secondary)
                    }
                    .padding(12)
                    .background(DoctorTheme.primaryLight)
                    .cornerRadius(12)
                    
                    Button {
                        Task {
                            let ok = await vm.registerSpecialist(
                                name: name,
                                email: email,
                                licenseNumber: licenseNumber,
                                specialty: specialty,
                                phone: phone,
                                password: password,
                                confirmPassword: confirmPassword
                            )
                            if ok { dismiss() }
                        }
                    } label: {
                        HStack {
                            if vm.isLoading { ProgressView().tint(.white) }
                            else {
                                Image(systemName: "paperplane.fill")
                                Text("Enviar Solicitud de Acceso").fontWeight(.bold)
                            }
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 16)
                        .background(brandTeal)
                        .foregroundColor(.white)
                        .cornerRadius(14)
                    }
                    .disabled(vm.isLoading)
                }
                .padding(22)
            }
            .background(Color.white)
            .navigationTitle("Registro Especialista")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Cerrar") { dismiss() }
                }
            }
            .onAppear {
                if !prefilledName.isEmpty { name = prefilledName }
                if !prefilledEmail.isEmpty { email = prefilledEmail }
            }
        }
    }
    
    private func docField(
        _ title: String,
        placeholder: String,
        text: Binding<String>,
        keyboard: UIKeyboardType = .default,
        autocap: TextInputAutocapitalization = .words
    ) -> some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(title).font(.caption).fontWeight(.semibold).foregroundColor(.secondary)
            TextField(placeholder, text: text)
                .keyboardType(keyboard)
                .textInputAutocapitalization(autocap)
                .autocorrectionDisabled()
                .padding(14)
                .background(Color(red: 0.97, green: 0.98, blue: 0.99))
                .cornerRadius(13)
                .overlay(RoundedRectangle(cornerRadius: 13).stroke(Color.black.opacity(0.08), lineWidth: 1))
        }
    }
}

// MARK: - Hoja Deslizable 2: Código Rápido de 6 Dígitos (Especialista)

struct SpecialistMagicCodeSheet: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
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
                
                Text("Código directo para Especialista")
                    .font(.title3)
                    .fontWeight(.bold)
                    .foregroundColor(DoctorTheme.ink)
                
                Text(stepSent ? "Ingresa el código de 6 dígitos enviado a \(email)." : "Recibe un código único de 6 dígitos en tu correo profesional autorizado.")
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
                        .foregroundColor(isError ? DoctorTheme.statusCancelled : DoctorTheme.statusFinished)
                        .multilineTextAlignment(.center)
                }
                
                if !stepSent {
                    TextField("medico@clinica.com", text: $email)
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
                            let res = await vm.sendOtpCode(email: email)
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
                            let res = await vm.verifyOtpCode(email: email, code: code)
                            await MainActor.run {
                                isBusy = false
                                if res.ok { dismiss() }
                                else {
                                    isError = true
                                    feedback = res.error
                                }
                            }
                        }
                    } label: {
                        HStack {
                            if isBusy { ProgressView().tint(.white) }
                            else { Text("Verificar e Ingresar").fontWeight(.bold) }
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

// MARK: - Hoja Deslizable 3: Recuperar Contraseña Profesional

struct SpecialistForgotPasswordSheet: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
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
                    
                    Text("Recuperar contraseña médica")
                        .font(.title3)
                        .fontWeight(.bold)
                        .foregroundColor(DoctorTheme.ink)
                    
                    Text(stepSent ? "Ingresa el código enviado a tu correo profesional y define tu nueva contraseña (mínimo 8 caracteres)." : "Enviaremos un código de 6 dígitos a tu correo profesional registrado.")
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
                            .foregroundColor(isError ? DoctorTheme.statusCancelled : DoctorTheme.statusFinished)
                            .multilineTextAlignment(.center)
                    }
                    
                    if !stepSent {
                        TextField("medico@clinica.com", text: $email)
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
                                let res = await vm.sendPasswordReset(email: email)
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
                        
                        SecureField("Nueva contraseña (mín. 8 caracteres)", text: $newPassword)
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
                                let res = await vm.confirmPasswordReset(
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
