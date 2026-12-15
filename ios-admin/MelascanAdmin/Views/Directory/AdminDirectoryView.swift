import SwiftUI

struct AdminDirectoryView: View {
    @EnvironmentObject var vm: AdminPortalViewModel
    @ObservedObject var api = AdminAPIService.shared
    @State private var showPrivacyPolicy = false
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // Cuenta Administrativa Activa
                    VStack(alignment: .leading, spacing: 10) {
                        HStack(spacing: 12) {
                            ZStack {
                                Circle()
                                    .fill(Color.white.opacity(0.2))
                                    .frame(width: 52, height: 52)
                                Image(systemName: "person.badge.shield.checkmark.fill")
                                    .font(.title2)
                                    .foregroundColor(.white)
                            }
                            VStack(alignment: .leading, spacing: 3) {
                                Text(vm.currentAdmin?.name ?? "Administrador")
                                    .font(.headline)
                                    .foregroundColor(.white)
                                Text(vm.currentAdmin?.email ?? "")
                                    .font(.caption)
                                    .foregroundColor(.white.opacity(0.85))
                                Text("Rol: Administrador Autorizado")
                                    .font(.caption2)
                                    .fontWeight(.bold)
                                    .padding(.horizontal, 8)
                                    .padding(.vertical, 3)
                                    .background(Color.white)
                                    .foregroundColor(AdminTheme.navyDark)
                                    .clipShape(Capsule())
                                    .padding(.top, 2)
                            }
                            Spacer()
                        }
                    }
                    .padding(18)
                    .background(AdminTheme.headerGradient)
                    .cornerRadius(18)
                    
                    // Pacientes Registrados
                    VStack(alignment: .leading, spacing: 12) {
                        HStack {
                            Image(systemName: "person.2.fill")
                                .foregroundColor(AdminTheme.primary)
                            Text("Pacientes Registrados (\(vm.patients.count))")
                                .font(.headline)
                                .foregroundColor(AdminTheme.navyDark)
                        }
                        
                        if vm.patients.isEmpty {
                            Text("No hay pacientes registrados aún.")
                                .font(.caption)
                                .foregroundColor(.secondary)
                        } else {
                            ForEach(vm.patients) { pat in
                                HStack {
                                    VStack(alignment: .leading, spacing: 3) {
                                        Text(pat.name)
                                            .font(.subheadline)
                                            .fontWeight(.bold)
                                            .foregroundColor(AdminTheme.navyDark)
                                        Text(pat.email)
                                            .font(.caption)
                                            .foregroundColor(.secondary)
                                        Text("\(pat.city) · Fototipo: \(pat.skinTone)")
                                            .font(.caption2)
                                            .foregroundColor(AdminTheme.primary)
                                    }
                                    Spacer()
                                    Text(pat.registeredAt)
                                        .font(.caption2)
                                        .foregroundColor(.secondary)
                                }
                                .padding(12)
                                .background(Color(UIColor.tertiarySystemBackground))
                                .cornerRadius(12)
                            }
                        }
                    }
                    .padding(16)
                    .background(AdminTheme.cardBackground)
                    .cornerRadius(18)
                    .overlay(RoundedRectangle(cornerRadius: 18).stroke(AdminTheme.border, lineWidth: 1))
                    
                    // Estado del Sistema
                    VStack(alignment: .leading, spacing: 8) {
                        Text("Estado de Enlace con Base de Datos")
                            .font(.subheadline)
                            .fontWeight(.bold)
                            .foregroundColor(AdminTheme.navyDark)
                        HStack {
                            Circle()
                                .fill(api.isBackendOnline ? AdminTheme.approvedGreen : AdminTheme.pendingAmber)
                                .frame(width: 9, height: 9)
                            Text(api.isBackendOnline ? "Enlazado en vivo (\(api.baseURL))" : "Servidor Laravel apagado (modo local)")
                                .font(.caption)
                                .foregroundColor(.secondary)
                            Spacer()
                        }
                    }
                    .padding(16)
                    .background(AdminTheme.cardBackground)
                    .cornerRadius(16)
                    .overlay(RoundedRectangle(cornerRadius: 16).stroke(AdminTheme.border, lineWidth: 1))
                    
                    // Seguridad Biométrica
                    VStack(alignment: .leading, spacing: 8) {
                        Toggle(isOn: $vm.biometricLockEnabled) {
                            Label("Proteger acceso con Face ID / Código", systemImage: "faceid")
                                .font(.subheadline)
                                .fontWeight(.semibold)
                                .foregroundColor(AdminTheme.navyDark)
                        }
                        .tint(AdminTheme.navyDark)
                        Text("Solicita verificación biométrica al abrir la aplicación administrativa.")
                            .font(.caption)
                            .foregroundColor(.secondary)
                    }
                    .padding(16)
                    .background(AdminTheme.cardBackground)
                    .cornerRadius(16)
                    .overlay(RoundedRectangle(cornerRadius: 16).stroke(AdminTheme.border, lineWidth: 1))
                    
                    // Política de Privacidad y Auditoría
                    Button {
                        showPrivacyPolicy = true
                    } label: {
                        HStack {
                            Image(systemName: "hand.raised.fill")
                                .foregroundColor(AdminTheme.primary)
                            Text("Política de Privacidad y Auditoría")
                                .font(.subheadline)
                                .fontWeight(.semibold)
                                .foregroundColor(AdminTheme.navyDark)
                            Spacer()
                            Image(systemName: "chevron.right")
                                .font(.caption)
                                .foregroundColor(.secondary)
                        }
                        .padding(16)
                        .background(AdminTheme.cardBackground)
                        .cornerRadius(16)
                        .overlay(RoundedRectangle(cornerRadius: 16).stroke(AdminTheme.border, lineWidth: 1))
                    }
                    
                    // Cerrar Sesión
                    Button(role: .destructive) {
                        vm.logout()
                    } label: {
                        HStack(spacing: 8) {
                            Image(systemName: "rectangle.portrait.and.arrow.right")
                            Text("Cerrar sesión administrativa")
                                .fontWeight(.bold)
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 15)
                        .background(AdminTheme.rejectedRed.opacity(0.1))
                        .foregroundColor(AdminTheme.rejectedRed)
                        .cornerRadius(14)
                    }
                }
                .padding()
            }
            .background(AdminTheme.background)
            .navigationTitle("Directorio y Cuenta")
            .navigationBarTitleDisplayMode(.inline)
            .sheet(isPresented: $showPrivacyPolicy) {
                PrivacyPolicyView()
            }
        }
    }
}
