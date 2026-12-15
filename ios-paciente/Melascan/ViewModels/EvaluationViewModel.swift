import Foundation
import UIKit

class EvaluationViewModel: ObservableObject {
    @Published var currentEvaluation = Evaluation()
    @Published var selectedImage: UIImage?
    @Published var isLoading: Bool = false
    @Published var errorMessage: String?
    @Published var calculationResult: RiskCalculationResult?
    @Published var evaluationHistory: [Evaluation] = []
    @Published var lastSavedEvaluation: Evaluation?
    
    private(set) var activeUserId: Int = 0
    
    func configureForUser(userId: Int, evolutionVM: EvolutionViewModel? = nil) {
        self.activeUserId = userId
        self.evaluationHistory = []
        
        Task {
            await refreshFromServer(evolutionVM: evolutionVM)
        }
    }
    
    func refreshFromServer(evolutionVM: EvolutionViewModel? = nil) async {
        guard activeUserId > 0 else { return }
        do {
            let (remoteEvals, remotePhotos) = try await APIService.shared.fetchEvaluations()
            await MainActor.run {
                self.evaluationHistory = remoteEvals
                evolutionVM?.syncPhotosFromBackend(userId: self.activeUserId, remotePhotos: remotePhotos)
            }
        } catch {
            await MainActor.run {
                self.errorMessage = error.localizedDescription
            }
        }
    }
    
    func resetForm(defaultSkin: String = "Trigueña", defaultHair: String = "Negro", defaultName: String = "") {
        var newEval = Evaluation()
        newEval.userId = activeUserId
        newEval.colorPiel = defaultSkin
        newEval.colorCabello = defaultHair
        newEval.nombrePaciente = defaultName
        currentEvaluation = newEval
        selectedImage = nil
        calculationResult = nil
        lastSavedEvaluation = nil
        errorMessage = nil
    }
    
    func previewRisk() -> RiskCalculationResult {
        return RiskCalculator.calcular(evaluation: currentEvaluation)
    }
    
    func submitEvaluation() async -> Bool {
        await MainActor.run { isLoading = true; errorMessage = nil }
        
        let localCalc = RiskCalculator.calcular(evaluation: currentEvaluation)
        var evalToSave = currentEvaluation
        evalToSave.userId = activeUserId
        if evalToSave.nombrePaciente.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty {
            evalToSave.nombrePaciente = "Paciente"
        }
        
        do {
            let remoteSaved = try await APIService.shared.submitEvaluation(
                evaluation: evalToSave,
                image: selectedImage
            )
            await MainActor.run {
                self.calculationResult = localCalc
                self.lastSavedEvaluation = remoteSaved
                self.evaluationHistory.insert(remoteSaved, at: 0)
                self.isLoading = false
            }
            return true
        } catch {
            await MainActor.run {
                self.errorMessage = error.localizedDescription
                self.isLoading = false
            }
            return false
        }
    }
}
