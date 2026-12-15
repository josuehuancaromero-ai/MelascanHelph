import SwiftUI
import Charts

struct EvolutionGalleryView: View {
    @EnvironmentObject var authVM: AuthViewModel
    @EnvironmentObject var evalVM: EvaluationViewModel
    @EnvironmentObject var evolutionVM: EvolutionViewModel
    
    @State private var showAddPhoto = false
    @State private var showNewEvaluation = false
    @State private var expandedEvaluationIds: Set<Int> = []
    @State private var exportedPdfURL: URL? = nil
    @State private var isExportingPdf = false
    
    // Orden cronológico para el gráfico (de más antiguo a más reciente)
    var chronologicalEvaluations: [Evaluation] {
        evalVM.evaluationHistory.reversed()
    }
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // 1. Resumen de Evaluaciones (igual a seguimiento.blade.php)
                    summaryCard
                    
                    // 2. Gráfico: Evolución del Nivel de Riesgo
                    riskEvolutionChartCard
                    
                    // 3. Seguimiento fotográfico de lesiones
                    photographicFollowupCard
                    
                    // 4. Historial detallado de respuestas ABCDE
                    detailedHistoryCard
                }
                .padding()
            }
            .background(AppTheme.background)
            .navigationTitle("Seguimiento")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    if let pdfURL = exportedPdfURL {
                        ShareLink(item: pdfURL) {
                            Label("Compartir PDF", systemImage: "square.and.arrow.up")
                        }
                    } else {
                        Button {
                            exportPdf()
                        } label: {
                            if isExportingPdf {
                                ProgressView()
                            } else {
                                Label("PDF", systemImage: "doc.richtext")
                            }
                        }
                    }
                }
                ToolbarItem(placement: .topBarTrailing) {
                    HStack(spacing: 12) {
                        Button {
                            evalVM.resetForm(
                                defaultSkin: authVM.currentUser?.perfil?.colorPiel ?? "Trigueña",
                                defaultHair: authVM.currentUser?.perfil?.colorCabello ?? "Negro",
                                defaultName: authVM.currentUser?.perfil?.nombreCompleto ?? authVM.currentUser?.name ?? ""
                            )
                            showNewEvaluation = true
                        } label: {
                            Image(systemName: "plus.circle.fill")
                        }
                        
                        ProfileAvatarButton()
                    }
                }
            }
            .sheet(isPresented: $showAddPhoto) {
                AddEvolutionPhotoView()
            }
            .sheet(isPresented: $showNewEvaluation) {
                ABCDEEvaluationView()
            }
        }
    }
    
    // MARK: - 1. Resumen
    
    private var summaryCard: some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack {
                Text("Resumen de Seguimiento")
                    .font(.headline)
                Spacer()
                Text("\(evalVM.evaluationHistory.count) evaluaciones")
                    .font(.caption)
                    .fontWeight(.bold)
                    .padding(.horizontal, 10)
                    .padding(.vertical, 4)
                    .background(AppTheme.primary)
                    .foregroundColor(.white)
                    .clipShape(Capsule())
            }
            
            if let latest = evalVM.evaluationHistory.first {
                Divider()
                HStack {
                    VStack(alignment: .leading, spacing: 4) {
                        Text("Última evaluación (\(latest.ubicacionAnatomica))")
                            .font(.subheadline)
                            .fontWeight(.semibold)
                        if let date = latest.createdAt {
                            Text(date.formatted(date: .abbreviated, time: .shortened))
                                .font(.caption)
                                .foregroundColor(.secondary)
                        }
                    }
                    Spacer()
                    RiskBadgeView(level: latest.nivelRiesgo ?? "Bajo", score: latest.puntajeTotal)
                }
            } else {
                Text("No hay evaluaciones todavía. Realiza tu primera evaluación ABCDE.")
                    .font(.subheadline)
                    .foregroundColor(.secondary)
            }
        }
        .padding()
        .background(AppTheme.cardBackground)
        .cornerRadius(16)
        .shadow(color: .black.opacity(0.03), radius: 6, x: 0, y: 2)
    }
    
    // MARK: - 2. Gráfico de Evolución del Nivel de Riesgo
    
    private var riskEvolutionChartCard: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("Evolución del Nivel de Riesgo")
                .font(.headline)
            
            if chronologicalEvaluations.isEmpty {
                Text("Sin datos suficientes para graficar.")
                    .font(.caption)
                    .foregroundColor(.secondary)
                    .padding(.vertical, 20)
            } else {
                Chart {
                    ForEach(Array(chronologicalEvaluations.enumerated()), id: \.offset) { index, eval in
                        let yValue = riskNumericValue(for: eval.nivelRiesgo ?? "Bajo")
                        let label = eval.createdAt?.formatted(.dateTime.day().month(.abbreviated)) ?? "#\(index + 1)"
                        
                        LineMark(
                            x: .value("Evaluación", "\(index + 1). \(label)"),
                            y: .value("Nivel", yValue)
                        )
                        .interpolationMethod(.catmullRom)
                        .foregroundStyle(AppTheme.primary)
                        
                        AreaMark(
                            x: .value("Evaluación", "\(index + 1). \(label)"),
                            y: .value("Nivel", yValue)
                        )
                        .interpolationMethod(.catmullRom)
                        .foregroundStyle(
                            LinearGradient(
                                colors: [AppTheme.primary.opacity(0.25), AppTheme.primary.opacity(0.0)],
                                startPoint: .top,
                                endPoint: .bottom
                            )
                        )
                        
                        PointMark(
                            x: .value("Evaluación", "\(index + 1). \(label)"),
                            y: .value("Nivel", yValue)
                        )
                        .symbolSize(90)
                        .foregroundStyle(AppTheme.riskColor(for: eval.nivelRiesgo ?? "Bajo"))
                    }
                }
                .chartYScale(domain: 0.5...3.5)
                .chartYAxis {
                    AxisMarks(values: [1, 2, 3]) { value in
                        AxisGridLine()
                        AxisValueLabel {
                            if let intVal = value.as(Int.self) {
                                Text(intVal == 3 ? "Alto" : intVal == 2 ? "Moderado" : "Bajo")
                                    .font(.caption2)
                            }
                        }
                    }
                }
                .frame(height: 190)
            }
            
            HStack(spacing: 12) {
                legendDot(color: AppTheme.riskLow, text: "Bajo")
                legendDot(color: AppTheme.riskModerate, text: "Moderado")
                legendDot(color: AppTheme.riskHigh, text: "Alto")
            }
            .font(.caption2)
            .foregroundColor(.secondary)
        }
        .padding()
        .background(AppTheme.cardBackground)
        .cornerRadius(16)
        .shadow(color: .black.opacity(0.03), radius: 6, x: 0, y: 2)
    }
    
    // MARK: - 3. Seguimiento Fotográfico de Lesiones
    
    private var photographicFollowupCard: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                VStack(alignment: .leading, spacing: 2) {
                    Text("Seguimiento fotográfico de lesiones")
                        .font(.headline)
                    Text("Sube fotos periódicas de la misma lesión para revisar su evolución.")
                        .font(.caption)
                        .foregroundColor(.secondary)
                }
                Spacer()
                Button {
                    showAddPhoto = true
                } label: {
                    Label("Subir foto", systemImage: "camera.fill")
                        .font(.caption)
                        .fontWeight(.bold)
                }
                .buttonStyle(.borderedProminent)
                .tint(AppTheme.primary)
            }
            
            ForEach(evalVM.evaluationHistory) { eval in
                let linkedPhotos = evolutionVM.photos.filter { $0.evaluationId == eval.id }
                
                VStack(alignment: .leading, spacing: 10) {
                    HStack {
                        Text("Lesión: \(eval.ubicacionAnatomica)")
                            .font(.subheadline)
                            .fontWeight(.bold)
                        Spacer()
                        if let date = eval.createdAt {
                            Text("Evaluación \(date.formatted(date: .numeric, time: .omitted))")
                                .font(.caption)
                                .foregroundColor(.secondary)
                        }
                    }
                    
                    ScrollView(.horizontal, showsIndicators: false) {
                        HStack(spacing: 12) {
                            // Foto inicial de la evaluación
                            VStack(alignment: .leading, spacing: 4) {
                                if let uiImage = eval.uiImage {
                                    Image(uiImage: uiImage)
                                        .resizable()
                                        .scaledToFill()
                                        .frame(width: 130, height: 105)
                                        .clipped()
                                        .cornerRadius(10)
                                } else {
                                    ZStack {
                                        RoundedRectangle(cornerRadius: 10)
                                            .fill(Color(UIColor.tertiarySystemFill))
                                            .frame(width: 130, height: 105)
                                        VStack(spacing: 4) {
                                            Image(systemName: "photo")
                                                .foregroundColor(AppTheme.primary)
                                            Text("Evaluación #\(eval.id ?? 1)")
                                                .font(.caption2)
                                                .foregroundColor(.secondary)
                                        }
                                    }
                                }
                                Text("Foto inicial")
                                    .font(.caption2)
                                    .foregroundColor(.secondary)
                            }
                            
                            // Fotos de evolución vinculadas
                            ForEach(linkedPhotos) { photo in
                                VStack(alignment: .leading, spacing: 4) {
                                    if let uiImg = photo.uiImage {
                                        Image(uiImage: uiImg)
                                            .resizable()
                                            .scaledToFill()
                                            .frame(width: 130, height: 105)
                                            .clipped()
                                            .cornerRadius(10)
                                    } else {
                                        ZStack {
                                            RoundedRectangle(cornerRadius: 10)
                                                .fill(AppTheme.primaryLight.opacity(0.6))
                                                .frame(width: 130, height: 105)
                                            VStack(spacing: 4) {
                                                Image(systemName: "waveform.path.ecg")
                                                    .foregroundColor(AppTheme.primary)
                                                Text("Control #\(photo.id)")
                                                    .font(.caption2)
                                                    .foregroundColor(AppTheme.primaryDark)
                                            }
                                        }
                                    }
                                    Text(photo.recordedAt)
                                        .font(.caption2)
                                        .fontWeight(.semibold)
                                    if let notes = photo.notes {
                                        Text(notes)
                                            .font(.caption2)
                                            .foregroundColor(.secondary)
                                            .lineLimit(1)
                                            .frame(maxWidth: 130, alignment: .leading)
                                    }
                                }
                            }
                        }
                    }
                }
                .padding(12)
                .background(Color(UIColor.tertiarySystemBackground))
                .cornerRadius(12)
                .overlay(
                    RoundedRectangle(cornerRadius: 12)
                        .stroke(Color(UIColor.separator).opacity(0.3), lineWidth: 1)
                )
            }
        }
        .padding()
        .background(AppTheme.cardBackground)
        .cornerRadius(16)
        .shadow(color: .black.opacity(0.03), radius: 6, x: 0, y: 2)
    }
    
    // MARK: - 4. Historial Detallado de Respuestas
    
    private var detailedHistoryCard: some View {
        VStack(alignment: .leading, spacing: 14) {
            Text("Historial detallado de respuestas")
                .font(.headline)
            
            ForEach(evalVM.evaluationHistory) { eval in
                let evalId = eval.id ?? 0
                let isExpanded = expandedEvaluationIds.contains(evalId)
                
                VStack(alignment: .leading, spacing: 10) {
                    HStack {
                        VStack(alignment: .leading, spacing: 3) {
                            Text(eval.nombrePaciente.isEmpty ? (authVM.currentUser?.name ?? "Paciente") : eval.nombrePaciente)
                                .font(.subheadline)
                                .fontWeight(.bold)
                            if let date = eval.createdAt {
                                Text("\(date.formatted(date: .abbreviated, time: .shortened)) · \(eval.ubicacionAnatomica)")
                                    .font(.caption)
                                    .foregroundColor(.secondary)
                            }
                        }
                        
                        Spacer()
                        
                        RiskBadgeView(level: eval.nivelRiesgo ?? "Bajo", score: eval.puntajeTotal)
                        
                        Button {
                            withAnimation {
                                if isExpanded {
                                    expandedEvaluationIds.remove(evalId)
                                } else {
                                    expandedEvaluationIds.insert(evalId)
                                }
                            }
                        } label: {
                            Text(isExpanded ? "Ocultar" : "Ver")
                                .font(.caption)
                                .fontWeight(.semibold)
                                .padding(.horizontal, 10)
                                .padding(.vertical, 5)
                                .background(Color(UIColor.tertiarySystemFill))
                                .cornerRadius(8)
                        }
                    }
                    
                    if isExpanded {
                        Divider()
                        VStack(alignment: .leading, spacing: 6) {
                            Text("Asimetría: \(eval.asimetria == 1 ? "Sí (1)" : "No (0)") • Bordes: \(eval.bordes == 1 ? "Sí (1)" : "No (0)") • Color: \(eval.color == 1 ? "Sí (1)" : "No (0)")")
                                .font(.caption)
                            Text("Diámetro >6mm: \(eval.diametro == 1 ? "Sí (1)" : "No (0)") • Evolución: \(eval.evolucion == 1 ? "Sí (1)" : "No (0)")")
                                .font(.caption)
                            Text("Síntomas alarma: \(eval.sintomasAlarma == 1 ? "Sí" : "No") • Antecedentes: \(eval.antecedentesFamiliares == 1 ? "Sí" : "No")")
                                .font(.caption)
                                .foregroundColor(.secondary)
                            
                            HStack(spacing: 12) {
                                HStack(spacing: 4) {
                                    Circle()
                                        .fill(PhototypeCatalog.skinColor(for: eval.colorPiel))
                                        .frame(width: 12, height: 12)
                                        .overlay(Circle().stroke(Color.gray.opacity(0.4), lineWidth: 0.5))
                                    Text("Piel: \(eval.colorPiel)")
                                        .font(.caption2)
                                        .fontWeight(.semibold)
                                }
                                HStack(spacing: 4) {
                                    Circle()
                                        .fill(PhototypeCatalog.hairColor(for: eval.colorCabello))
                                        .frame(width: 12, height: 12)
                                    Text("Cabello: \(eval.colorCabello)")
                                        .font(.caption2)
                                        .fontWeight(.semibold)
                                }
                            }
                            .padding(.top, 2)
                        }
                    }
                }
                .padding(12)
                .background(Color(UIColor.tertiarySystemBackground))
                .cornerRadius(12)
            }
        }
        .padding()
        .background(AppTheme.cardBackground)
        .cornerRadius(16)
        .shadow(color: .black.opacity(0.03), radius: 6, x: 0, y: 2)
    }
    
    // MARK: - Helpers
    
    private func exportPdf() {
        isExportingPdf = true
        Task {
            if let url = try? await APIService.shared.fetchSeguimientoPdf() {
                await MainActor.run {
                    self.exportedPdfURL = url
                    self.isExportingPdf = false
                }
            } else {
                await MainActor.run {
                    self.isExportingPdf = false
                }
            }
        }
    }
    
    private func riskNumericValue(for risk: String) -> Int {
        switch risk.lowercased() {
        case "alto": return 3
        case "moderado": return 2
        default: return 1
        }
    }
    
    private func legendDot(color: Color, text: String) -> some View {
        HStack(spacing: 4) {
            Circle()
                .fill(color)
                .frame(width: 8, height: 8)
            Text(text)
                .fontWeight(.semibold)
        }
    }
}
