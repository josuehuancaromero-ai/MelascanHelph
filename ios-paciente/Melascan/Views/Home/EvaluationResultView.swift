import SwiftUI

struct EvaluationResultView: View {
    @EnvironmentObject var evalVM: EvaluationViewModel
    @Environment(\.dismiss) private var dismiss
    var onCloseToHome: (() -> Void)? = nil
    
    var body: some View {
        ScrollView {
            VStack(spacing: 20) {
                if let result = evalVM.calculationResult {
                    // Tarjeta Principal de Nivel de Riesgo
                    riskSummaryCard(result: result)
                    
                    // Imagen evaluada si existe
                    if let image = evalVM.selectedImage {
                        evaluatedImageCard(image: image)
                    }
                    
                    // Desglose de Puntuación
                    scoreBreakdownCard(result: result)
                    
                    // Estado del Análisis IA de Imagen (si aplica)
                    if let iaStatus = evalVM.lastSavedEvaluation?.ia2Status, iaStatus != "no_aplica" {
                        iaAnalysisStatusCard(status: iaStatus)
                    }
                    
                    // Recomendaciones Clínicas
                    recommendationsCard(result: result)
                    
                    // Acciones Rápidas
                    actionsSection
                } else {
                    ProgressView()
                }
            }
            .padding()
        }
        .background(AppTheme.background)
        .navigationTitle("Resultado Clínico")
        .navigationBarTitleDisplayMode(.inline)
        .navigationBarBackButtonHidden(true)
    }
    
    // MARK: - Subviews
    
    private func riskSummaryCard(result: RiskCalculationResult) -> some View {
        let color = AppTheme.riskColor(for: result.nivelRiesgo)
        return VStack(spacing: 14) {
            ZStack {
                Circle()
                    .fill(color.opacity(0.14))
                    .frame(width: 88, height: 88)
                Circle()
                    .stroke(color.opacity(0.3), lineWidth: 2)
                    .frame(width: 88, height: 88)
                Image(systemName: iconName(for: result.nivelRiesgo))
                    .font(.system(size: 38, weight: .bold))
                    .foregroundColor(color)
            }
            
            VStack(spacing: 4) {
                Text("NIVEL DE RIESGO DETECTADO")
                    .font(.caption2)
                    .fontWeight(.bold)
                    .tracking(1.1)
                    .foregroundColor(.secondary)
                
                Text("Riesgo \(result.nivelRiesgo.capitalized)")
                    .font(.title)
                    .fontWeight(.heavy)
                    .foregroundColor(color)
            }
            
            Text(result.descripcion)
                .font(.subheadline)
                .foregroundColor(.secondary)
                .multilineTextAlignment(.center)
                .padding(.horizontal, 12)
            
            HStack(spacing: 6) {
                Image(systemName: "checkmark.circle.fill")
                    .foregroundColor(AppTheme.accent)
                Text("Registrado automáticamente en Seguimiento")
                    .font(.caption)
                    .fontWeight(.semibold)
                    .foregroundColor(AppTheme.primaryDark)
            }
            .padding(.horizontal, 14)
            .padding(.vertical, 7)
            .background(AppTheme.primaryLight)
            .clipShape(Capsule())
        }
        .frame(maxWidth: .infinity)
        .padding(.vertical, 24)
        .padding(.horizontal, 12)
        .background(AppTheme.cardBackground)
        .cornerRadius(22)
        .overlay(
            RoundedRectangle(cornerRadius: 22)
                .stroke(color.opacity(0.25), lineWidth: 1.5)
        )
        .shadow(color: color.opacity(0.08), radius: 12, x: 0, y: 5)
    }
    
    private func evaluatedImageCard(image: UIImage) -> some View {
        VStack(alignment: .leading, spacing: 10) {
            HStack {
                Image(systemName: "camera.Macro")
                    .foregroundColor(AppTheme.primary)
                Text("Lesión Registrada")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            Image(uiImage: image)
                .resizable()
                .scaledToFill()
                .frame(maxWidth: .infinity)
                .frame(height: 200)
                .clipped()
                .cornerRadius(14)
        }
        .padding(18)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(AppTheme.subtleBorder, lineWidth: 1)
        )
        .shadow(color: .black.opacity(0.03), radius: 6, x: 0, y: 3)
    }
    
    private func scoreBreakdownCard(result: RiskCalculationResult) -> some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack(spacing: 8) {
                Image(systemName: "chart.bar.doc.horizontal.fill")
                    .foregroundColor(AppTheme.primary)
                Text("Desglose de la Evaluación")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            
            row(title: "Puntaje Base (Regla ABCDE)", value: String(format: "%.1f pts", result.puntajeBase))
            Divider()
            row(title: "Ponderación Clínica Adicional", value: String(format: "+%.1f pts", result.factorClinico))
            Divider()
            row(title: "Ponderación por Fototipo", value: String(format: "+%.1f pts", result.factorFototipo))
            Divider()
            row(title: "Puntaje Ponderado Total", value: String(format: "%.1f / 5.0", result.puntajeTotal), isBold: true)
        }
        .padding(18)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(AppTheme.subtleBorder, lineWidth: 1)
        )
        .shadow(color: .black.opacity(0.03), radius: 6, x: 0, y: 3)
    }
    
    private func iaAnalysisStatusCard(status: String) -> some View {
        HStack(spacing: 12) {
            Image(systemName: "cpu.fill")
                .font(.title2)
                .foregroundColor(AppTheme.primary)
            VStack(alignment: .leading, spacing: 3) {
                Text("Análisis Automatizado de Imagen")
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .foregroundColor(AppTheme.primaryDark)
                Text(
                    status == "completado"
                    ? "Procesado y adjuntado a tu ficha clínica."
                    : "Tu imagen fue enviada a análisis dermatológico en segundo plano (Estado: \(status))."
                )
                .font(.caption)
                .foregroundColor(.secondary)
            }
            Spacer()
        }
        .padding(16)
        .background(AppTheme.cardBackground)
        .cornerRadius(16)
        .overlay(RoundedRectangle(cornerRadius: 16).stroke(AppTheme.subtleBorder, lineWidth: 1))
    }
    
    private func recommendationsCard(result: RiskCalculationResult) -> some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack(spacing: 8) {
                Image(systemName: "stethoscope")
                    .foregroundColor(AppTheme.primary)
                Text("Recomendaciones Médicas")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            
            ForEach(result.recomendaciones, id: \.self) { rec in
                HStack(alignment: .top, spacing: 10) {
                    Image(systemName: "checkmark.circle.fill")
                        .foregroundColor(AppTheme.riskColor(for: result.nivelRiesgo))
                        .font(.subheadline)
                        .padding(.top, 1)
                    Text(rec)
                        .font(.subheadline)
                        .foregroundColor(.primary)
                }
            }
        }
        .frame(maxWidth: .infinity, alignment: .leading)
        .padding(18)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(AppTheme.subtleBorder, lineWidth: 1)
        )
        .shadow(color: .black.opacity(0.03), radius: 6, x: 0, y: 3)
    }
    
    private var actionsSection: some View {
        VStack(spacing: 12) {
            Button {
                if let onCloseToHome = onCloseToHome {
                    onCloseToHome()
                } else {
                    dismiss()
                }
                DispatchQueue.main.asyncAfter(deadline: .now() + 0.25) {
                    NotificationCenter.default.post(name: NSNotification.Name("MelascanGoToAppointments"), object: nil)
                }
            } label: {
                HStack(spacing: 8) {
                    Image(systemName: "calendar.badge.plus")
                    Text("Agendar Cita con Especialista")
                        .fontWeight(.bold)
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 16)
                .background(AppTheme.accentGradient)
                .foregroundColor(.white)
                .cornerRadius(16)
                .shadow(color: AppTheme.accent.opacity(0.3), radius: 8, x: 0, y: 4)
            }
            
            Button {
                if let onCloseToHome = onCloseToHome {
                    onCloseToHome()
                } else {
                    dismiss()
                }
            } label: {
                HStack(spacing: 8) {
                    Image(systemName: "house.fill")
                    Text("Cerrar y Volver al Inicio")
                        .fontWeight(.bold)
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 15)
                .background(AppTheme.primaryLight)
                .foregroundColor(AppTheme.primaryDark)
                .cornerRadius(16)
            }
        }
        .padding(.top, 4)
    }
    
    private func row(title: String, value: String, isBold: Bool = false) -> some View {
        HStack {
            Text(title)
                .font(.subheadline)
                .foregroundColor(isBold ? .primary : .secondary)
                .fontWeight(isBold ? .bold : .regular)
            Spacer()
            Text(value)
                .font(.subheadline)
                .fontWeight(isBold ? .heavy : .semibold)
                .foregroundColor(isBold ? AppTheme.primary : .primary)
        }
    }
    
    private func iconName(for risk: String) -> String {
        switch risk.lowercased() {
        case "alto": return "exclamationmark.triangle.fill"
        case "moderado": return "exclamationmark.circle.fill"
        default: return "checkmark.shield.fill"
        }
    }
}
