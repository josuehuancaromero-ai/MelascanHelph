import Foundation
import UIKit

struct EvolutionPhoto: Identifiable, Codable {
    let id: Int
    let patientId: Int
    var evaluationId: Int?
    let imagePath: String
    let lesionArea: String
    let notes: String?
    let recordedAt: String
    let evolutionDiffPercentage: Double?
    var localImageData: Data?
    
    var uiImage: UIImage? {
        guard let data = localImageData else { return nil }
        return UIImage(data: data)
    }
    
    enum CodingKeys: String, CodingKey {
        case id
        case patientId = "patient_id"
        case evaluationId = "evaluation_id"
        case imagePath = "image_path"
        case lesionArea = "lesion_area"
        case notes
        case recordedAt = "recorded_at"
        case evolutionDiffPercentage = "evolution_diff_percentage"
        case localImageData
    }
}
