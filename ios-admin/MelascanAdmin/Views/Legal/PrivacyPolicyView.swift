import SwiftUI

struct PrivacyPolicyView: View {
    @Environment(\.dismiss) private var dismiss
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 16) {
                    VStack(alignment: .leading, spacing: 8) {
                        HStack(spacing: 8) {
                            Image(systemName: "lock.shield.fill")
                                .foregroundColor(AdminTheme.navyDark)
                            Text("Seguridad y Gobernanza Administrativa")
                                .font(.headline)
                                .foregroundColor(AdminTheme.navyDark)
                        }
                        Text("El Portal Administrativo de MELASCAN es de uso exclusivo para personal autorizado encargado de verificar matrículas profesionales y supervisar la operación de la plataforma.")
                            .font(.subheadline)
                            .foregroundColor(.primary)
                    }
                    .padding(16)
                    .background(AdminTheme.primaryLight)
                    .cornerRadius(16)
                    
                    sectionCard(
                        icon: "person.badge.key.fill",
                        title: "1. Verificación de Especialistas",
                        bodyText: "Los datos profesionales y números de matrícula enviados por los médicos solicitantes se revisan únicamente con fines de acreditación antes de habilitar su acceso al sistema clínico."
                    )
                    
                    sectionCard(
                        icon: "faceid",
                        title: "2. Control de Acceso y Biometría",
                        bodyText: "La sesión administrativa utiliza tokens cifrados en el Keychain de iOS con expiración automática y protección biométrica opcional (Face ID / Código) para prevenir accesos no autorizados."
                    )
                    
                    sectionCard(
                        icon: "eye.slash.fill",
                        title: "3. Privacidad de Datos de Pacientes",
                        bodyText: "El rol administrativo gestiona directorios y verificaciones de cuentas sin acceder a fotografías clínicas privadas ni diagnósticos individuales de los pacientes."
                    )
                }
                .padding()
            }
            .background(AdminTheme.background)
            .navigationTitle("Privacidad y Auditoría")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .confirmationAction) {
                    Button("Cerrar") { dismiss() }
                }
            }
        }
    }
    
    private func sectionCard(icon: String, title: String, bodyText: String) -> some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack(spacing: 8) {
                Image(systemName: icon)
                    .foregroundColor(AdminTheme.primary)
                Text(title)
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .foregroundColor(AdminTheme.navyDark)
            }
            Text(bodyText)
                .font(.caption)
                .foregroundColor(.secondary)
                .fixedSize(horizontal: false, vertical: true)
        }
        .padding(16)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(AdminTheme.cardBackground)
        .cornerRadius(16)
        .overlay(RoundedRectangle(cornerRadius: 16).stroke(AdminTheme.border, lineWidth: 1))
    }
}
