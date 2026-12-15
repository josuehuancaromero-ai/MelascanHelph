import SwiftUI

struct PrivacyPolicyView: View {
    @Environment(\.dismiss) private var dismiss
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 18) {
                    // Aviso Médico Obligatorio (Apple Health Guidelines)
                    VStack(alignment: .leading, spacing: 8) {
                        HStack(spacing: 8) {
                            Image(systemName: "exclamationmark.triangle.fill")
                                .foregroundColor(AppTheme.riskModerate)
                            Text("Aviso Médico Importante")
                                .font(.headline)
                                .foregroundColor(AppTheme.primaryDark)
                        }
                        Text("MELASCAN es una herramienta de orientación preventiva, triaje dermatológico (Regla ABCDE) y gestión de citas. Los resultados mostrados no constituyen un diagnóstico médico definitivo ni sustituyen una valoración clínica presencial.")
                            .font(.subheadline)
                            .foregroundColor(.primary)
                    }
                    .padding(16)
                    .background(AppTheme.riskModerate.opacity(0.12))
                    .cornerRadius(16)
                    .overlay(
                        RoundedRectangle(cornerRadius: 16)
                            .stroke(AppTheme.riskModerate.opacity(0.35), lineWidth: 1)
                    )
                    
                    sectionCard(
                        icon: "person.text.rectangle.fill",
                        title: "1. Datos Personales y Clínicos",
                        bodyText: "Recopilamos tus datos de registro (nombre y correo), características de fototipo (tono de piel y color de cabello), respuestas del cuestionario ABCDE, fotografías de lesiones cutáneas y tu historial de citas médicas."
                    )
                    
                    sectionCard(
                        icon: "camera.viewfinder",
                        title: "2. Uso de Cámara, Galería y Ubicación",
                        bodyText: "• Cámara y Galería: Se utilizan exclusivamente para fotografiar lesiones cutáneas y registrar su evolución para tu seguimiento y el de tu especialista.\n• Ubicación GPS: Se usa únicamente en el apartado de Hospitales para mostrarte centros médicos cercanos."
                    )
                    
                    sectionCard(
                        icon: "lock.shield.fill",
                        title: "3. Seguridad y Confidencialidad",
                        bodyText: "Tu sesión se protege mediante tokens cifrados en el Keychain de iOS y comunicación segura. Tus fotografías e historial clínico solo son accesibles para ti y el especialista con el que agendes consulta."
                    )
                    
                    sectionCard(
                        icon: "hand.raised.fill",
                        title: "4. Control y Derechos del Usuario",
                        bodyText: "Puedes actualizar tu perfil en cualquier momento, exportar tu historial de seguimiento en formato PDF o solicitar la eliminación de tu cuenta y registros clínicos."
                    )
                }
                .padding()
            }
            .background(AppTheme.background)
            .navigationTitle("Privacidad y Aviso Médico")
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
                    .foregroundColor(AppTheme.primary)
                Text(title)
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .foregroundColor(AppTheme.primaryDark)
            }
            Text(bodyText)
                .font(.caption)
                .foregroundColor(.secondary)
                .fixedSize(horizontal: false, vertical: true)
        }
        .padding(16)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(AppTheme.cardBackground)
        .cornerRadius(16)
        .overlay(RoundedRectangle(cornerRadius: 16).stroke(AppTheme.subtleBorder, lineWidth: 1))
    }
}
