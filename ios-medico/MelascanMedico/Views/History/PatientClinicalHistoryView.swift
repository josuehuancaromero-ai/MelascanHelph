import SwiftUI
import PhotosUI
import UniformTypeIdentifiers

struct PatientClinicalHistoryView: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
    
    @State private var searchQuery = ""
    @State private var attachCategory = "Imagen"
    @State private var selectedPhotoItem: PhotosPickerItem? = nil
    @State private var showFileImporter = false
    @State private var showComparisonModal = false
    @State private var comparisonEval: PatientEvaluationRecord? = nil
    @State private var comparisonPhoto: PatientEvolutionPhotoRecord? = nil
    
    var filteredPatients: [ClinicalPatient] {
        let q = searchQuery.trimmingCharacters(in: .whitespacesAndNewlines).lowercased()
        if q.isEmpty { return vm.patients }
        return vm.patients.filter {
            $0.displayName.lowercased().contains(q)
            || $0.document.lowercased().contains(q)
            || "\($0.id)" == q
        }
    }
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // 1. Buscador de Pacientes
                    searchPatientsCard
                    
                    if let patient = vm.selectedPatient {
                        // 2. Ficha de Datos Clínicos del Paciente
                        patientIdentityCard(patient: patient)
                        
                        // 3. Evaluaciones MELASCAN del Paciente (ABCDE + Seguimiento Fotográfico)
                        melascanEvaluationsSection
                        
                        // 4. Resultados y Documentos Adjuntos
                        attachmentsSection
                        
                        // 5. Línea de Tiempo Clínica
                        clinicalTimelineSection
                    } else if vm.patients.isEmpty {
                        VStack(spacing: 12) {
                            ZStack {
                                Circle()
                                    .fill(DoctorTheme.primaryLight)
                                    .frame(width: 68, height: 68)
                                Image(systemName: "lock.shield")
                                    .font(.system(size: 30))
                                    .foregroundColor(DoctorTheme.primary)
                            }
                            Text("Sin pacientes asignados todavía")
                                .font(.headline)
                                .foregroundColor(DoctorTheme.ink)
                            Text("Por privacidad médica, en este apartado únicamente aparecen los pacientes que hayan agendado una cita contigo.")
                                .font(.subheadline)
                                .foregroundColor(.secondary)
                                .multilineTextAlignment(.center)
                                .padding(.horizontal, 12)
                        }
                        .padding(28)
                        .frame(maxWidth: .infinity)
                        .background(DoctorTheme.cardBackground)
                        .cornerRadius(18)
                        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
                    }
                }
                .padding()
            }
            .background(DoctorTheme.background)
            .navigationTitle("Historia Clínica")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    DoctorAvatarButton()
                }
            }
            .sheet(isPresented: $showComparisonModal) {
                evolutionComparisonSheet
            }
        }
    }
    
    // MARK: - 1. Buscador
    
    private var searchPatientsCard: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("Historia clínica del paciente")
                .font(.headline)
                .foregroundColor(DoctorTheme.ink)
            
            HStack(spacing: 8) {
                Image(systemName: "magnifyingglass")
                    .foregroundColor(.secondary)
                TextField("Documento, nombre o número de expediente", text: $searchQuery)
                    .font(.subheadline)
                if !searchQuery.isEmpty {
                    Button {
                        searchQuery = ""
                    } label: {
                        Image(systemName: "xmark.circle.fill")
                            .foregroundColor(.secondary)
                    }
                }
            }
            .padding(11)
            .background(Color(UIColor.tertiarySystemFill))
            .cornerRadius(12)
            
            ScrollView(.horizontal, showsIndicators: false) {
                HStack(spacing: 10) {
                    ForEach(filteredPatients) { pat in
                        let isSelected = vm.selectedPatient?.id == pat.id
                        Button {
                            vm.loadPatientHistory(patient: pat)
                        } label: {
                            VStack(alignment: .leading, spacing: 3) {
                                Text(pat.displayName)
                                    .font(.caption)
                                    .fontWeight(.bold)
                                    .foregroundColor(isSelected ? .white : DoctorTheme.ink)
                                Text("\(pat.document) · Exp #\(pat.id)")
                                    .font(.caption2)
                                    .foregroundColor(isSelected ? .white.opacity(0.85) : .secondary)
                            }
                            .padding(.horizontal, 14)
                            .padding(.vertical, 10)
                            .background(isSelected ? DoctorTheme.primary : DoctorTheme.primaryLight)
                            .cornerRadius(12)
                        }
                    }
                }
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - 2. Ficha Clínica del Paciente
    
    private func patientIdentityCard(patient: ClinicalPatient) -> some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack {
                Image(systemName: "person.text.rectangle.fill")
                    .foregroundColor(.white)
                Text(patient.displayName)
                    .font(.title3)
                    .fontWeight(.heavy)
                    .foregroundColor(.white)
                Spacer()
                Text("Exp #\(patient.id)")
                    .font(.caption)
                    .fontWeight(.bold)
                    .padding(.horizontal, 10)
                    .padding(.vertical, 4)
                    .background(Color.white.opacity(0.2))
                    .foregroundColor(.white)
                    .clipShape(Capsule())
            }
            
            Text("Documento \(patient.document) · Nacimiento \(patient.birthDate ?? "—")")
                .font(.caption)
                .foregroundColor(.white.opacity(0.9))
            
            Divider().background(Color.white.opacity(0.25))
            
            Text("Alergias: \(patient.allergies ?? "No registradas")")
                .font(.caption)
                .fontWeight(.semibold)
                .foregroundColor(.white)
            
            Text("Antecedentes: \(patient.background ?? "No registrados")")
                .font(.caption)
                .foregroundColor(.white.opacity(0.9))
        }
        .padding(18)
        .background(DoctorTheme.headerGradient)
        .cornerRadius(18)
    }
    
    // MARK: - 3. Evaluaciones MELASCAN
    
    private var melascanEvaluationsSection: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                Image(systemName: "camera.viewfinder")
                    .foregroundColor(DoctorTheme.primary)
                Text("Evaluaciones MELASCAN")
                    .font(.headline)
                    .foregroundColor(DoctorTheme.ink)
            }
            
            if vm.selectedPatientEvaluations.isEmpty {
                Text("Este paciente no tiene evaluaciones MELASCAN registradas.")
                    .font(.subheadline)
                    .foregroundColor(.secondary)
            } else {
                ForEach(vm.selectedPatientEvaluations) { eval in
                    evaluationCard(eval: eval)
                }
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    private func evaluationCard(eval: PatientEvaluationRecord) -> some View {
        let riskColor = DoctorTheme.riskColor(for: eval.riskLevel)
        return VStack(alignment: .leading, spacing: 12) {
            HStack(alignment: .top) {
                VStack(alignment: .leading, spacing: 3) {
                    Text("Evaluación MELASCAN · Riesgo \(eval.riskLevel)")
                        .font(.subheadline)
                        .fontWeight(.bold)
                        .foregroundColor(riskColor)
                    Text("\(eval.date) · Lesión: \(eval.location)")
                        .font(.caption)
                        .foregroundColor(.secondary)
                }
                Spacer()
                Text(String(format: "Puntaje %.1f / 5", eval.score))
                    .font(.caption)
                    .fontWeight(.bold)
                    .padding(.horizontal, 10)
                    .padding(.vertical, 5)
                    .background(riskColor.opacity(0.14))
                    .foregroundColor(riskColor)
                    .clipShape(Capsule())
            }
            
            // Las 7 respuestas ABCDE y clínicas
            let cols = [GridItem(.flexible()), GridItem(.flexible())]
            LazyVGrid(columns: cols, alignment: .leading, spacing: 6) {
                answerBadge("Asimetría", val: eval.asymmetry)
                answerBadge("Bordes irregulares", val: eval.irregularBorders)
                answerBadge("Varios colores", val: eval.multipleColors)
                answerBadge("Diámetro >6mm", val: eval.diameter)
                answerBadge("Evolución", val: eval.evolution)
                answerBadge("Síntomas alarma", val: eval.warningSymptoms)
                answerBadge("Antecedentes fam.", val: eval.familyHistory)
            }
            
            // Galería de Seguimiento Fotográfico y Comparador
            VStack(alignment: .leading, spacing: 8) {
                Text("Seguimiento fotográfico")
                    .font(.caption)
                    .fontWeight(.bold)
                    .foregroundColor(DoctorTheme.ink)
                
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 12) {
                        // Foto Inicial
                        VStack(alignment: .leading, spacing: 4) {
                            if let img = eval.uiImage {
                                Image(uiImage: img)
                                    .resizable()
                                    .scaledToFill()
                                    .frame(width: 125, height: 95)
                                    .clipped()
                                    .cornerRadius(10)
                            } else {
                                ZStack {
                                    RoundedRectangle(cornerRadius: 10)
                                        .fill(DoctorTheme.primaryLight)
                                        .frame(width: 125, height: 95)
                                    VStack(spacing: 4) {
                                        Image(systemName: "photo.fill")
                                            .foregroundColor(DoctorTheme.primary)
                                        Text("Foto inicial")
                                            .font(.caption2)
                                            .foregroundColor(DoctorTheme.primary)
                                    }
                                }
                            }
                            Text("Foto inicial · \(eval.date.prefix(10))")
                                .font(.caption2)
                                .foregroundColor(.secondary)
                        }
                        
                        // Fotos de Evolución con botón "Comparar con foto inicial"
                        ForEach(eval.evolutionPhotos) { photo in
                            VStack(alignment: .leading, spacing: 4) {
                                if let pImg = photo.uiImage {
                                    Image(uiImage: pImg)
                                        .resizable()
                                        .scaledToFill()
                                        .frame(width: 125, height: 95)
                                        .clipped()
                                        .cornerRadius(10)
                                } else {
                                    ZStack {
                                        RoundedRectangle(cornerRadius: 10)
                                            .fill(DoctorTheme.accentTeal.opacity(0.15))
                                            .frame(width: 125, height: 95)
                                        VStack(spacing: 4) {
                                            Image(systemName: "arrow.triangle.2.circlepath.camera.fill")
                                                .foregroundColor(DoctorTheme.accentTeal)
                                            Text("Evolución")
                                                .font(.caption2)
                                                .foregroundColor(DoctorTheme.accentTeal)
                                        }
                                    }
                                }
                                Text("Evolución · \(photo.takenAt)")
                                    .font(.caption2)
                                    .fontWeight(.semibold)
                                
                                Button {
                                    comparisonEval = eval
                                    comparisonPhoto = photo
                                    showComparisonModal = true
                                } label: {
                                    Text("Comparar con foto inicial")
                                        .font(.caption2)
                                        .fontWeight(.bold)
                                        .padding(.horizontal, 8)
                                        .padding(.vertical, 4)
                                        .background(DoctorTheme.primary)
                                        .foregroundColor(.white)
                                        .cornerRadius(6)
                                }
                            }
                        }
                    }
                }
            }
            
            Text("Resultado de orientación y triaje automatizado; no constituye un diagnóstico médico definitivo.")
                .font(.caption2)
                .foregroundColor(.secondary)
        }
        .padding(14)
        .background(Color(UIColor.tertiarySystemBackground))
        .cornerRadius(14)
        .overlay(RoundedRectangle(cornerRadius: 14).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    private func answerBadge(_ label: String, val: Int) -> some View {
        HStack(spacing: 4) {
            Circle()
                .fill(val == 1 ? DoctorTheme.statusCancelled : DoctorTheme.statusFinished)
                .frame(width: 6, height: 6)
            Text("\(label):")
                .font(.caption2)
                .foregroundColor(.secondary)
            Text(val == 1 ? "Sí" : "No")
                .font(.caption2)
                .fontWeight(.bold)
                .foregroundColor(val == 1 ? DoctorTheme.statusCancelled : DoctorTheme.ink)
        }
    }
    
    // MARK: - 4. Resultados y Documentos Adjuntos (Carga Real de PDF/Imagen)
    
    private var attachmentsSection: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("Resultados y documentos adjuntos")
                .font(.headline)
                .foregroundColor(DoctorTheme.ink)
            
            HStack(spacing: 8) {
                Picker("Categoría", selection: $attachCategory) {
                    Text("Laboratorio").tag("Laboratorio")
                    Text("Imagen").tag("Imagen")
                    Text("Otro").tag("Otro")
                }
                .pickerStyle(.menu)
                .padding(6)
                .background(Color(UIColor.tertiarySystemFill))
                .cornerRadius(8)
                
                PhotosPicker(selection: $selectedPhotoItem, matching: .images) {
                    Label("Foto", systemImage: "photo.fill")
                        .font(.caption)
                        .fontWeight(.bold)
                        .padding(.horizontal, 12)
                        .padding(.vertical, 9)
                        .background(DoctorTheme.primaryLight)
                        .foregroundColor(DoctorTheme.primary)
                        .cornerRadius(8)
                }
                .onChange(of: selectedPhotoItem) { _, newItem in
                    guard let newItem else { return }
                    Task {
                        if let data = try? await newItem.loadTransferable(type: Data.self) {
                            vm.uploadRealAttachment(
                                category: attachCategory,
                                fileName: "estudio_clinico_\(Int(Date().timeIntervalSince1970)).jpg",
                                fileData: data,
                                mimeType: "image/jpeg"
                            )
                        }
                        selectedPhotoItem = nil
                    }
                }
                
                Button {
                    showFileImporter = true
                } label: {
                    Label("Archivo PDF", systemImage: "doc.fill")
                        .font(.caption)
                        .fontWeight(.bold)
                        .padding(.horizontal, 12)
                        .padding(.vertical, 9)
                        .background(DoctorTheme.primary)
                        .foregroundColor(.white)
                        .cornerRadius(8)
                }
            }
            .fileImporter(
                isPresented: $showFileImporter,
                allowedContentTypes: [.pdf, .image],
                allowsMultipleSelection: false
            ) { result in
                if case .success(let urls) = result, let url = urls.first {
                    let accessing = url.startAccessingSecurityScopedResource()
                    defer { if accessing { url.stopAccessingSecurityScopedResource() } }
                    if let data = try? Data(contentsOf: url) {
                        let mime = url.pathExtension.lowercased() == "pdf" ? "application/pdf" : "image/jpeg"
                        vm.uploadRealAttachment(
                            category: attachCategory,
                            fileName: url.lastPathComponent,
                            fileData: data,
                            mimeType: mime
                        )
                    }
                }
            }
            
            if vm.selectedPatientAttachments.isEmpty {
                Text("No hay archivos adjuntos anteriores.")
                    .font(.caption)
                    .foregroundColor(.secondary)
            } else {
                ForEach(vm.selectedPatientAttachments) { att in
                    HStack {
                        Image(systemName: "paperclip")
                            .foregroundColor(DoctorTheme.primary)
                        Text("\(att.category) · \(att.fileName)")
                            .font(.caption)
                            .fontWeight(.semibold)
                        Spacer()
                        Text(att.uploadedAt)
                            .font(.caption2)
                            .foregroundColor(.secondary)
                    }
                    .padding(.vertical, 4)
                }
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - 5. Línea de Tiempo Clínica
    
    private var clinicalTimelineSection: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                Image(systemName: "list.bullet.clipboard.fill")
                    .foregroundColor(DoctorTheme.primary)
                Text("Línea de tiempo clínica")
                    .font(.headline)
                    .foregroundColor(DoctorTheme.ink)
            }
            
            if vm.selectedPatientTimeline.isEmpty {
                Text("Todavía no hay consultas registradas.")
                    .font(.subheadline)
                    .foregroundColor(.secondary)
            } else {
                ForEach(vm.selectedPatientTimeline) { item in
                    VStack(alignment: .leading, spacing: 8) {
                        HStack {
                            Text(item.diagnosis)
                                .font(.subheadline)
                                .fontWeight(.bold)
                                .foregroundColor(DoctorTheme.ink)
                            Spacer()
                            Text(item.date)
                                .font(.caption2)
                                .foregroundColor(.secondary)
                        }
                        
                        Text("\(item.specialty) · \(item.doctor)\(item.diagnosisCode != nil ? " · CIE-10 \(item.diagnosisCode!)" : "")")
                            .font(.caption)
                            .foregroundColor(DoctorTheme.primary)
                        
                        Text(item.evaluation)
                            .font(.caption)
                            .foregroundColor(.primary)
                        
                        if let treat = item.treatmentName, !treat.isEmpty {
                            Text("Rutina: \(treat)\(item.followUpOn != nil ? " · Control: \(item.followUpOn!)" : "")")
                                .font(.caption2)
                                .fontWeight(.semibold)
                                .foregroundColor(DoctorTheme.accentTeal)
                        }
                        
                        ForEach(item.prescriptions) { rx in
                            Label("Receta emitida: \(rx.medicamento) (\(rx.dosis) · \(rx.frecuencia))", systemImage: "pills.fill")
                                .font(.caption2)
                                .foregroundColor(DoctorTheme.primary)
                        }
                        
                        ForEach(item.orders) { ord in
                            Label("\(ord.tipo): \(ord.items.joined(separator: ", "))", systemImage: "flask.fill")
                                .font(.caption2)
                                .foregroundColor(.secondary)
                        }
                        
                        if let cert = item.certificate {
                            Label("Certificado \(cert.numero) (\(cert.tipo))", systemImage: "doc.badge.checkmark")
                                .font(.caption2)
                                .foregroundColor(DoctorTheme.statusFinished)
                        }
                    }
                    .padding(14)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .background(Color(UIColor.tertiarySystemBackground))
                    .cornerRadius(12)
                    .overlay(
                        HStack {
                            Rectangle()
                                .fill(DoctorTheme.primary)
                                .frame(width: 4)
                            Spacer()
                        }
                        .clipShape(RoundedRectangle(cornerRadius: 12))
                    )
                }
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - Modal Comparador Lado a Lado (#evolution-comparison-dialog)
    
    private var evolutionComparisonSheet: some View {
        NavigationStack {
            VStack(spacing: 18) {
                Text("Comparación de evolución fotográfica")
                    .font(.headline)
                
                HStack(spacing: 14) {
                    VStack(spacing: 8) {
                        ZStack {
                            RoundedRectangle(cornerRadius: 14)
                                .fill(DoctorTheme.primaryLight)
                                .frame(height: 200)
                            if let img = comparisonEval?.uiImage {
                                Image(uiImage: img)
                                    .resizable()
                                    .scaledToFit()
                                    .frame(height: 200)
                                    .cornerRadius(14)
                            } else {
                                VStack(spacing: 6) {
                                    Image(systemName: "photo.fill")
                                        .font(.largeTitle)
                                        .foregroundColor(DoctorTheme.primary)
                                    Text("Fotografía Inicial")
                                        .font(.caption)
                                }
                            }
                        }
                        Text("Foto inicial · \(comparisonEval?.date.prefix(10) ?? "")")
                            .font(.caption)
                            .fontWeight(.semibold)
                    }
                    
                    VStack(spacing: 8) {
                        ZStack {
                            RoundedRectangle(cornerRadius: 14)
                                .fill(DoctorTheme.accentTeal.opacity(0.15))
                                .frame(height: 200)
                            if let img = comparisonPhoto?.uiImage {
                                Image(uiImage: img)
                                    .resizable()
                                    .scaledToFit()
                                    .frame(height: 200)
                                    .cornerRadius(14)
                            } else {
                                VStack(spacing: 6) {
                                    Image(systemName: "camera.Macro")
                                        .font(.largeTitle)
                                        .foregroundColor(DoctorTheme.accentTeal)
                                    Text("Fotografía de Control")
                                        .font(.caption)
                                }
                            }
                        }
                        Text("Evolución · \(comparisonPhoto?.takenAt ?? "")")
                            .font(.caption)
                            .fontWeight(.semibold)
                    }
                }
                
                if let notes = comparisonPhoto?.caption {
                    Text("Observación: \(notes)")
                        .font(.subheadline)
                        .foregroundColor(.secondary)
                        .padding()
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .background(DoctorTheme.cardBackground)
                        .cornerRadius(12)
                }
                
                Spacer()
            }
            .padding()
            .background(DoctorTheme.background)
            .toolbar {
                ToolbarItem(placement: .confirmationAction) {
                    Button("Cerrar") { showComparisonModal = false }
                }
            }
        }
    }
}
