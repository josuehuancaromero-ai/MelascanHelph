import Foundation
import UIKit

class EvolutionViewModel: ObservableObject {
    @Published var photos: [EvolutionPhoto] = []
    @Published var isLoading: Bool = false
    @Published var errorMessage: String?
    
    private(set) var activeUserId: Int = 0
    
    func configureForUser(userId: Int) {
        self.activeUserId = userId
        self.photos = []
    }
    
    func syncPhotosFromBackend(userId: Int, remotePhotos: [EvolutionPhoto]) {
        guard self.activeUserId == userId else { return }
        self.photos = remotePhotos
    }
    
    func addPhoto(image: UIImage?, evaluationId: Int?, area: String, notes: String) {
        guard let evalId = evaluationId else { return }
        Task {
            await MainActor.run { isLoading = true; errorMessage = nil }
            do {
                let remotePhoto = try await APIService.shared.uploadEvolutionPhoto(
                    evaluationId: evalId,
                    image: image,
                    caption: notes
                )
                await MainActor.run {
                    self.photos.insert(remotePhoto, at: 0)
                    self.isLoading = false
                }
            } catch {
                await MainActor.run {
                    self.errorMessage = error.localizedDescription
                    self.isLoading = false
                }
            }
        }
    }
}
