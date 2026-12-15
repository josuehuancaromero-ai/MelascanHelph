import SwiftUI

struct PrivacyPolicyView: View {
    @Environment(\.dismiss) private var dismiss
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 16) {
                    VStack(alignment: .leading, spacing: 8) {
                        HStack(spacing: 8) {
                            Image(systemName: "stethoscope")
                                .foregroundColor(DoctorTheme.primary)
                            Text("Responsabilidad Clínica y Secreto Profesional")
                                .font(.headline)
                                .foregroundColor(DoctorTheme.ink)
                        }
                        Text("El Portal del Especialista de MELASCAN está destinado exclusivamente a médicos verificados. Las evaluaciones ABCDE y los análisis automatizados de imagen son herramientas de apoyo al triaje y no reemplazan el criterio clínico del profesional.")
                            .font(.subheadline)
                            .foregroundColor(.primary)
                    }
                    .padding(16)
                    .background(DoctorTheme.primaryLight)
                    .cornerRadius(16)
                    
                    sectionCard(
                        icon: "lock.shield.fill",
                        title: "1. Protección de Expedientes Clínicos",
                        bodyText: "Toda la información de pacientes, signos vitales, diagnósticos CIE-10, recetas y fotografías dermatológicas se transmite de forma autenticada y se protege mediante tokens cifrados en el Keychain y verificación biométrica opcional (Face ID)."
                    )
                    
                    sectionCard(
                        icon: "location.fill",
                        title: "2. Ubicación del Consultorio",
                        bodyText: "Las coordenadas GPS ingresadas en tu perfil profesional se utilizan únicamente para mostrar la ubicación de tu consultorio a los pacientes que agenden cita contigo."
                    )
                    
                    sectionCard(
                        icon: "doc.badge.checkmark",
                        title: "3. Auditoría de Consultas y Recetas",
                        bodyText: "Cada receta médica, orden de laboratorio o certificado emitido queda registrado con la identidad y matrícula profesional del especialista emisor."
                    )
                }
                .padding()
            }
            .background(DoctorTheme.background)
            .navigationTitle("Privacidad y Uso Clínico")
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
                    .foregroundColor(DoctorTheme.primary)
                Text(title)
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .foregroundColor(DoctorTheme.ink)
            }
            Text(bodyText)
                .font(.caption)
                .foregroundColor(.secondary)
                .fixedSize(horizontal: false, vertical: true)
        }
        .padding(16)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(16)
        .overlay(RoundedRectangle(cornerRadius: 16).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
}
