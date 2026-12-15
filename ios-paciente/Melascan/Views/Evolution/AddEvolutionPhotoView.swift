import SwiftUI

struct AddEvolutionPhotoView: View {
    @EnvironmentObject var evalVM: EvaluationViewModel
    @EnvironmentObject var evolutionVM: EvolutionViewModel
    @Environment(\.dismiss) private var dismiss
    
    @State private var selectedEvaluationId: Int? = nil
    @State private var selectedImage: UIImage?
    @State private var area: String = "Torso / Espalda"
    @State private var notes: String = ""
    @State private var showCamera = false
    @State private var showGallery = false
    
    let areas = [
        "Cabeza / Cuello",
        "Torso / Espalda",
        "Brazos / Manos",
        "Piernas / Pies"
    ]
    
    var body: some View {
        NavigationStack {
            Form {
                if !evalVM.evaluationHistory.isEmpty {
                    Section("Lesión / Evaluación Inicial") {
                        Picker("Evaluación vinculada", selection: $selectedEvaluationId) {
                            ForEach(evalVM.evaluationHistory) { eval in
                                let dateStr = eval.createdAt?.formatted(date: .numeric, time: .omitted) ?? "Reciente"
                                Text("\(dateStr) · \(eval.ubicacionAnatomica) · Riesgo \(eval.nivelRiesgo ?? "Bajo")")
                                    .tag(eval.id as Int?)
                            }
                        }
                        .onChange(of: selectedEvaluationId) { _, newValue in
                            if let found = evalVM.evaluationHistory.first(where: { $0.id == newValue }) {
                                area = found.ubicacionAnatomica
                            }
                        }
                    }
                }
                
                Section("Fotografía de Seguimiento") {
                    if let image = selectedImage {
                        ZStack(alignment: .topTrailing) {
                            Image(uiImage: image)
                                .resizable()
                                .scaledToFill()
                                .frame(height: 200)
                                .clipped()
                                .cornerRadius(12)
                            
                            Button {
                                selectedImage = nil
                            } label: {
                                Image(systemName: "xmark.circle.fill")
                                    .font(.title2)
                                    .foregroundColor(.white)
                                    .padding(6)
                            }
                        }
                    } else {
                        HStack(spacing: 16) {
                            Button {
                                showCamera = true
                            } label: {
                                Label("Cámara", systemImage: "camera.fill")
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(AppTheme.primary)
                            
                            Button {
                                showGallery = true
                            } label: {
                                Label("Galería", systemImage: "photo")
                            }
                            .buttonStyle(.bordered)
                        }
                        .frame(maxWidth: .infinity, alignment: .center)
                        .padding(.vertical, 10)
                    }
                }
                
                Section("Zona Anatómica") {
                    Picker("Área de la Lesión", selection: $area) {
                        ForEach(areas, id: \.self) {
                            Text($0).tag($0)
                        }
                    }
                }
                
                Section("Nota (opcional)") {
                    TextField("Cambios observados en la lesión...", text: $notes, axis: .vertical)
                        .lineLimit(3...5)
                }
            }
            .navigationTitle("Subir Foto de Evolución")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancelar") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Subir") {
                        evolutionVM.addPhoto(
                            image: selectedImage,
                            evaluationId: selectedEvaluationId,
                            area: area,
                            notes: notes
                        )
                        dismiss()
                    }
                    .fontWeight(.bold)
                }
            }
            .onAppear {
                if selectedEvaluationId == nil, let first = evalVM.evaluationHistory.first {
                    selectedEvaluationId = first.id
                    area = first.ubicacionAnatomica
                }
            }
            .sheet(isPresented: $showCamera) {
                CameraPicker(sourceType: .camera, selectedImage: $selectedImage)
            }
            .sheet(isPresented: $showGallery) {
                CameraPicker(sourceType: .photoLibrary, selectedImage: $selectedImage)
            }
        }
    }
}
