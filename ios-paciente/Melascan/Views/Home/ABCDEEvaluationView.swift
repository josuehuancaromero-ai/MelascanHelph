import SwiftUI

struct ABCDEEvaluationView: View {
    @EnvironmentObject var evalVM: EvaluationViewModel
    @Environment(\.dismiss) private var dismiss
    
    @State private var showCamera = false
    @State private var showPhotoLibrary = false
    @State private var showResult = false
    
    let ubicaciones = [
        "Cabeza / Cuello",
        "Torso / Espalda",
        "Brazos / Manos",
        "Piernas / Pies"
    ]
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // Encabezado del Triaje ABCDE con paleta unificada
                    HStack(spacing: 14) {
                        ZStack {
                            Circle()
                                .fill(Color.white.opacity(0.2))
                                .frame(width: 48, height: 48)
                            Image(systemName: "waveform.path.ecg.rectangle.fill")
                                .font(.title2)
                                .foregroundColor(.white)
                        }
                        
                        VStack(alignment: .leading, spacing: 3) {
                            Text("MELASCAN: Triaje ABCDE")
                                .font(.headline)
                                .fontWeight(.bold)
                                .foregroundColor(.white)
                            Text("Evaluación clínica dermatológica y análisis de riesgo")
                                .font(.caption)
                                .foregroundColor(.white.opacity(0.88))
                        }
                        Spacer()
                    }
                    .padding(18)
                    .background(AppTheme.heroGradient)
                    .cornerRadius(18)
                    .shadow(color: AppTheme.primary.opacity(0.25), radius: 8, x: 0, y: 4)
                    
                    // Datos del Paciente
                    VStack(alignment: .leading, spacing: 8) {
                        HStack(spacing: 6) {
                            Image(systemName: "person.text.rectangle.fill")
                                .foregroundColor(AppTheme.primary)
                            Text("Nombre del Paciente")
                                .font(.subheadline)
                                .fontWeight(.bold)
                                .foregroundColor(AppTheme.primaryDark)
                        }
                        TextField("Ej. Juan Perez", text: $evalVM.currentEvaluation.nombrePaciente)
                            .padding(12)
                            .background(Color(UIColor.tertiarySystemFill))
                            .cornerRadius(12)
                    }
                    .padding(16)
                    .background(AppTheme.cardBackground)
                    .cornerRadius(18)
                    .overlay(RoundedRectangle(cornerRadius: 18).stroke(AppTheme.subtleBorder, lineWidth: 1))
                    .shadow(color: .black.opacity(0.025), radius: 5, x: 0, y: 2)
                    
                    // Sección 1: Captura de Foto
                    photoSection
                    
                    // Sección 2: Cuestionario ABCDE
                    abcdeSection
                    
                    // Sección 3: Preguntas Clínicas y Ubicación
                    clinicalQuestionsSection
                    
                    // Sección 4: Fototipo Visual de Piel y Cabello
                    phototypeSection
                    
                    // Barra de riesgo en vivo
                    liveRiskCard
                    
                    // Botón de Envío
                    submitButton
                }
                .padding()
            }
            .background(AppTheme.background)
            .navigationTitle("Evaluación ABCDE")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancelar") { dismiss() }
                        .foregroundColor(AppTheme.primary)
                }
            }
            .sheet(isPresented: $showCamera) {
                CameraPicker(sourceType: .camera, selectedImage: $evalVM.selectedImage)
            }
            .sheet(isPresented: $showPhotoLibrary) {
                CameraPicker(sourceType: .photoLibrary, selectedImage: $evalVM.selectedImage)
            }
            .navigationDestination(isPresented: $showResult) {
                EvaluationResultView(onCloseToHome: {
                    dismiss()
                })
            }
        }
    }
    
    // MARK: - Sections
    
    private var photoSection: some View {
        VStack(spacing: 12) {
            if let image = evalVM.selectedImage {
                ZStack(alignment: .topTrailing) {
                    Image(uiImage: image)
                        .resizable()
                        .scaledToFill()
                        .frame(maxWidth: .infinity)
                        .frame(height: 220)
                        .clipped()
                        .cornerRadius(18)
                    
                    Button {
                        evalVM.selectedImage = nil
                    } label: {
                        Image(systemName: "xmark.circle.fill")
                            .font(.title2)
                            .foregroundColor(.white)
                            .shadow(radius: 4)
                            .padding(10)
                    }
                }
            } else {
                VStack(spacing: 12) {
                    ZStack {
                        Circle()
                            .fill(AppTheme.primaryLight)
                            .frame(width: 64, height: 64)
                        Image(systemName: "camera.viewfinder")
                            .font(.system(size: 30, weight: .semibold))
                            .foregroundColor(AppTheme.primary)
                    }
                    
                    Text("Fotografía de la lesión (opcional)")
                        .font(.headline)
                        .foregroundColor(AppTheme.primaryDark)
                    Text("Usa una fotografía enfocada, bien iluminada y sin filtros")
                        .font(.caption)
                        .foregroundColor(.secondary)
                        .multilineTextAlignment(.center)
                    
                    HStack(spacing: 14) {
                        Button {
                            showCamera = true
                        } label: {
                            Label("Cámara", systemImage: "camera.fill")
                                .font(.subheadline)
                                .fontWeight(.bold)
                                .padding(.horizontal, 18)
                                .padding(.vertical, 11)
                                .background(AppTheme.heroGradient)
                                .foregroundColor(.white)
                                .cornerRadius(12)
                        }
                        
                        Button {
                            showPhotoLibrary = true
                        } label: {
                            Label("Galería", systemImage: "photo.on.rectangle")
                                .font(.subheadline)
                                .fontWeight(.bold)
                                .padding(.horizontal, 18)
                                .padding(.vertical, 11)
                                .background(AppTheme.primaryLight)
                                .foregroundColor(AppTheme.primaryDark)
                                .cornerRadius(12)
                        }
                    }
                    .padding(.top, 4)
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 22)
                .padding(.horizontal, 14)
                .background(AppTheme.cardBackground)
                .cornerRadius(18)
                .overlay(
                    RoundedRectangle(cornerRadius: 18)
                        .stroke(AppTheme.primary.opacity(0.28), style: StrokeStyle(lineWidth: 1.5, dash: [6]))
                )
            }
        }
    }
    
    private var abcdeSection: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack(spacing: 8) {
                Image(systemName: "magnifyingglass.circle.fill")
                    .font(.title3)
                    .foregroundColor(AppTheme.primary)
                Text("Regla ABCDE (Observación visual)")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            
            Divider()
            
            toggleItem(
                letter: "A",
                title: "Asimetría",
                subtitle: "¿La lesión es asimétrica?",
                isOn: Binding(
                    get: { evalVM.currentEvaluation.asimetria == 1 },
                    set: { evalVM.currentEvaluation.asimetria = $0 ? 1 : 0 }
                )
            )
            
            toggleItem(
                letter: "B",
                title: "Bordes Irregulares",
                subtitle: "¿Tiene bordes irregulares?",
                isOn: Binding(
                    get: { evalVM.currentEvaluation.bordes == 1 },
                    set: { evalVM.currentEvaluation.bordes = $0 ? 1 : 0 }
                )
            )
            
            toggleItem(
                letter: "C",
                title: "Color Desigual",
                subtitle: "¿Tiene más de dos colores?",
                isOn: Binding(
                    get: { evalVM.currentEvaluation.color == 1 },
                    set: { evalVM.currentEvaluation.color = $0 ? 1 : 0 }
                )
            )
            
            toggleItem(
                letter: "D",
                title: "Diámetro > 6mm",
                subtitle: "¿Mide más de 6mm?",
                isOn: Binding(
                    get: { evalVM.currentEvaluation.diametro == 1 },
                    set: { evalVM.currentEvaluation.diametro = $0 ? 1 : 0 }
                )
            )
            
            toggleItem(
                letter: "E",
                title: "Evolución",
                subtitle: "¿Ha cambiado recientemente?",
                isOn: Binding(
                    get: { evalVM.currentEvaluation.evolucion == 1 },
                    set: { evalVM.currentEvaluation.evolucion = $0 ? 1 : 0 }
                )
            )
        }
        .padding(18)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(AppTheme.subtleBorder, lineWidth: 1))
        .shadow(color: .black.opacity(0.025), radius: 5, x: 0, y: 2)
    }
    
    private var clinicalQuestionsSection: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack(spacing: 8) {
                Image(systemName: "heart.text.square.fill")
                    .font(.title3)
                    .foregroundColor(AppTheme.accent)
                Text("Factores Clínicos Complementarios")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            
            Divider()
            
            toggleSimpleItem(
                title: "Síntomas de alarma",
                subtitle: "¿La lesión pica, duele o ha sangrado?",
                isOn: Binding(
                    get: { evalVM.currentEvaluation.sintomasAlarma == 1 },
                    set: { evalVM.currentEvaluation.sintomasAlarma = $0 ? 1 : 0 }
                )
            )
            
            toggleSimpleItem(
                title: "Antecedentes familiares",
                subtitle: "¿Tienes familiares de primer grado con historial de cáncer de piel?",
                isOn: Binding(
                    get: { evalVM.currentEvaluation.antecedentesFamiliares == 1 },
                    set: { evalVM.currentEvaluation.antecedentesFamiliares = $0 ? 1 : 0 }
                )
            )
            
            VStack(alignment: .leading, spacing: 6) {
                Text("¿Dónde se encuentra la lesión?")
                    .font(.subheadline)
                    .fontWeight(.semibold)
                
                Picker("Ubicación", selection: $evalVM.currentEvaluation.ubicacionAnatomica) {
                    ForEach(ubicaciones, id: \.self) {
                        Text($0).tag($0)
                    }
                }
                .pickerStyle(.menu)
                .frame(maxWidth: .infinity, alignment: .leading)
                .padding(.horizontal, 12)
                .padding(.vertical, 8)
                .background(Color(UIColor.tertiarySystemFill))
                .cornerRadius(12)
            }
        }
        .padding(18)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(AppTheme.subtleBorder, lineWidth: 1))
        .shadow(color: .black.opacity(0.025), radius: 5, x: 0, y: 2)
    }
    
    private var phototypeSection: some View {
        VStack(alignment: .leading, spacing: 18) {
            HStack(spacing: 8) {
                Image(systemName: "swatchpalette.fill")
                    .font(.title3)
                    .foregroundColor(AppTheme.primary)
                Text("Fototipo de Piel y Cabello")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            
            // Tarjetas visuales de Tono de Piel con sus círculos de color
            PhototypeGridSelector(
                title: "Tono de Piel (Fototipo de Fitzpatrick)",
                options: PhototypeCatalog.skinTones,
                selection: $evalVM.currentEvaluation.colorPiel,
                isSkinTone: true
            )
            
            Divider()
            
            // Tarjetas visuales de Color de Cabello con sus círculos de color
            PhototypeGridSelector(
                title: "Color de Cabello",
                options: PhototypeCatalog.hairColors,
                selection: $evalVM.currentEvaluation.colorCabello,
                isSkinTone: false
            )
        }
        .padding(18)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(AppTheme.subtleBorder, lineWidth: 1))
        .shadow(color: .black.opacity(0.025), radius: 5, x: 0, y: 2)
    }
    
    private var liveRiskCard: some View {
        let preview = evalVM.previewRisk()
        return HStack {
            VStack(alignment: .leading, spacing: 4) {
                Text("ESTIMACIÓN PRELIMINAR EN VIVO")
                    .font(.caption2)
                    .fontWeight(.bold)
                    .foregroundColor(.secondary)
                Text("Puntuación: \(String(format: "%.1f", preview.puntajeTotal)) / 5.0")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            Spacer()
            RiskBadgeView(level: preview.nivelRiesgo, score: preview.puntajeTotal)
        }
        .padding(16)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(AppTheme.riskColor(for: preview.nivelRiesgo).opacity(0.35), lineWidth: 1.5)
        )
    }
    
    private var submitButton: some View {
        Button {
            Task {
                let success = await evalVM.submitEvaluation()
                if success {
                    showResult = true
                }
            }
        } label: {
            HStack(spacing: 8) {
                if evalVM.isLoading {
                    ProgressView()
                        .progressViewStyle(CircularProgressViewStyle(tint: .white))
                } else {
                    Image(systemName: "checkmark.seal.fill")
                    Text("Obtener Resultado Clínico")
                        .fontWeight(.bold)
                }
            }
            .frame(maxWidth: .infinity)
            .padding(.vertical, 16)
            .background(AppTheme.heroGradient)
            .foregroundColor(.white)
            .cornerRadius(16)
            .shadow(color: AppTheme.primary.opacity(0.3), radius: 8, x: 0, y: 4)
        }
        .disabled(evalVM.isLoading)
    }
    
    // MARK: - Helper Views
    
    private func toggleItem(letter: String, title: String, subtitle: String, isOn: Binding<Bool>) -> some View {
        HStack(alignment: .center, spacing: 12) {
            Text(letter)
                .font(.headline)
                .fontWeight(.bold)
                .foregroundColor(isOn.wrappedValue ? .white : AppTheme.primary)
                .frame(width: 34, height: 34)
                .background(isOn.wrappedValue ? AppTheme.primary : AppTheme.primaryLight)
                .clipShape(Circle())
            
            VStack(alignment: .leading, spacing: 2) {
                Text(title)
                    .font(.subheadline)
                    .fontWeight(.semibold)
                Text(subtitle)
                    .font(.caption)
                    .foregroundColor(.secondary)
            }
            
            Spacer()
            
            Toggle("", isOn: isOn)
                .labelsHidden()
                .tint(AppTheme.primary)
        }
    }
    
    private func toggleSimpleItem(title: String, subtitle: String, isOn: Binding<Bool>) -> some View {
        HStack(alignment: .center, spacing: 12) {
            VStack(alignment: .leading, spacing: 2) {
                Text(title)
                    .font(.subheadline)
                    .fontWeight(.semibold)
                Text(subtitle)
                    .font(.caption)
                    .foregroundColor(.secondary)
            }
            Spacer()
            Toggle("", isOn: isOn)
                .labelsHidden()
                .tint(AppTheme.primary)
        }
    }
}
