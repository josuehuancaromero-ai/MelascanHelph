import SwiftUI

struct AdminLoginView: View {
    @EnvironmentObject var vm: AdminPortalViewModel
    
    @State private var email = ""
    @State private var password = ""
    @State private var rememberMe = true
    @State private var showPrivacyPolicy = false
    @State private var showServerConfig = false
    @State private var customServerURL = AdminAPIService.shared.baseURL
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 22) {
                    // Encabezado oficial de admin-login.blade.php (#172b4d -> #344563)
                    VStack(alignment: .leading, spacing: 8) {
                        HStack(spacing: 8) {
                            Image(systemName: "lock.shield.fill")
                                .font(.title3)
                                .foregroundColor(.white)
                            Text("ACCESO RESTRINGIDO")
                                .font(.caption)
                                .fontWeight(.bold)
                                .tracking(1.3)
                                .foregroundColor(.white.opacity(0.8))
                        }
                        
                        Text("Portal administrativo")
                            .font(.title)
                            .fontWeight(.heavy)
                            .foregroundColor(.white)
                        
                        Text("Solo para cuentas autorizadas de MELASCAN.")
                            .font(.subheadline)
                            .foregroundColor(.white.opacity(0.85))
                    }
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(24)
                    .background(AdminTheme.headerGradient)
                    .cornerRadius(22)
                    .shadow(color: AdminTheme.navyDark.opacity(0.28), radius: 14, x: 0, y: 6)
                    
                    // Error si las credenciales no son de admin
                    if let error = vm.authError {
                        HStack(alignment: .top, spacing: 10) {
                            Image(systemName: "exclamationmark.shield.fill")
                                .foregroundColor(AdminTheme.rejectedRed)
                            Text(error)
                                .font(.caption)
                                .fontWeight(.semibold)
                                .foregroundColor(AdminTheme.rejectedRed)
                        }
                        .padding(14)
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .background(AdminTheme.rejectedRed.opacity(0.1))
                        .cornerRadius(14)
                    }
                    
                    // Tarjeta del Formulario
                    VStack(spacing: 16) {
                        VStack(alignment: .leading, spacing: 6) {
                            Text("Correo electrónico")
                                .font(.caption)
                                .fontWeight(.semibold)
                                .foregroundColor(.secondary)
                            TextField("admin@melascan.com", text: $email)
                                .keyboardType(.emailAddress)
                                .textInputAutocapitalization(.never)
                                .autocorrectionDisabled()
                                .padding(14)
                                .background(Color(UIColor.tertiarySystemFill))
                                .cornerRadius(12)
                        }
                        
                        VStack(alignment: .leading, spacing: 6) {
                            Text("Contraseña")
                                .font(.caption)
                                .fontWeight(.semibold)
                                .foregroundColor(.secondary)
                            SecureField("Contraseña administrativa", text: $password)
                                .padding(14)
                                .background(Color(UIColor.tertiarySystemFill))
                                .cornerRadius(12)
                        }
                        
                        Toggle("Mantener sesión iniciada", isOn: $rememberMe)
                            .font(.subheadline)
                            .tint(AdminTheme.navyDark)
                        
                        Button {
                            Task {
                                await vm.login(email: email, password: password)
                            }
                        } label: {
                            HStack(spacing: 8) {
                                if vm.isLoading {
                                    ProgressView().tint(.white)
                                } else {
                                    Image(systemName: "key.fill")
                                    Text("Ingresar al panel")
                                        .fontWeight(.bold)
                                }
                            }
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 16)
                            .background(AdminTheme.headerGradient)
                            .foregroundColor(.white)
                            .cornerRadius(14)
                        }
                        .disabled(vm.isLoading)
                    }
                    .padding(20)
                    .background(AdminTheme.cardBackground)
                    .cornerRadius(20)
                    .overlay(RoundedRectangle(cornerRadius: 20).stroke(AdminTheme.border, lineWidth: 1))
                    
                    HStack(spacing: 14) {
                        Button {
                            showPrivacyPolicy = true
                        } label: {
                            Label("Política de Privacidad y Auditoría", systemImage: "hand.raised.fill")
                                .font(.caption2)
                                .foregroundColor(.secondary)
                        }
                        
                        #if DEBUG
                        Button {
                            customServerURL = AdminAPIService.shared.baseURL
                            showServerConfig = true
                        } label: {
                            Image(systemName: "globe")
                                .font(.system(size: 14, weight: .medium))
                                .foregroundColor(.secondary.opacity(0.75))
                                .frame(width: 30, height: 30)
                                .background(Color.black.opacity(0.05))
                                .clipShape(Circle())
                        }
                        .buttonStyle(.plain)
                        #endif
                    }
                }
                .padding()
                .padding(.top, 16)
            }
            .background(AdminTheme.background)
            .sheet(isPresented: $showPrivacyPolicy) {
                PrivacyPolicyView()
            }
            .sheet(isPresented: $showServerConfig) {
                AdminServerConfigSheet(customURL: $customServerURL)
            }
        }
    }
}

struct AdminServerConfigSheet: View {
    @Binding var customURL: String
    @ObservedObject private var api = AdminAPIService.shared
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
                        .foregroundColor(AdminTheme.navyDark)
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
                                    .foregroundColor(url.hasPrefix("https://") ? .green : AdminTheme.navyDark)
                                Text(url)
                                    .font(.caption)
                                    .foregroundColor(.primary)
                                    .lineLimit(1)
                                    .truncationMode(.middle)
                                Spacer()
                                if api.baseURL == url {
                                    Image(systemName: "checkmark")
                                        .font(.caption.weight(.bold))
                                        .foregroundColor(AdminTheme.navyDark)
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
