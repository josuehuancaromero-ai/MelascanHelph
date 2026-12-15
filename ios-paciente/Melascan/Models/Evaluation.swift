import Foundation
import UIKit

struct Evaluation: Identifiable, Codable {
    var id: Int?
    var userId: Int?
    var nombrePaciente: String = ""
    
    // Regla ABCDE (0 o 1)
    var asimetria: Int = 0
    var bordes: Int = 0
    var color: Int = 0
    var diametro: Int = 0
    var evolucion: Int = 0
    
    // Factores clínicos complementarios
    var sintomasAlarma: Int = 0 // Dolor, sangrado, picazón
    var antecedentesFamiliares: Int = 0
    var ubicacionAnatomica: String = "Cabeza / Cuello"
    var colorPiel: String = "Trigueña"
    var colorCabello: String = "Negro"
    
    // Resultados calculados
    var puntajeBase: Double?
    var factorClinico: Double?
    var factorFototipo: Double?
    var puntajeTotal: Double?
    var nivelRiesgo: String?
    
    // Análisis IA2
    var ia2Status: String?
    var ia2Resumen: String?
    
    // Imagen capturada y fecha
    var imagePath: String?
    var localImageData: Data?
    var createdAt: Date?
    
    var uiImage: UIImage? {
        guard let data = localImageData else { return nil }
        return UIImage(data: data)
    }
    
    enum CodingKeys: String, CodingKey {
        case id
        case userId = "user_id"
        case nombrePaciente = "nombre_paciente"
        case asimetria, bordes, color, diametro, evolucion
        case sintomasAlarma = "sintomas_alarma"
        case antecedentesFamiliares = "antecedentes_familiares"
        case ubicacionAnatomica = "ubicacion_anatomica"
        case colorPiel = "color_piel"
        case colorCabello = "color_cabello"
        case puntajeBase = "puntaje_base"
        case factorClinico = "factor_clinico"
        case factorFototipo = "factor_fototipo"
        case puntajeTotal = "puntaje_total"
        case nivelRiesgo = "nivel_riesgo"
        case ia2Status = "ia2_status"
        case ia2Resumen = "ia2_resumen"
        case imagePath = "image_path"
        case localImageData
        case createdAt = "created_at"
    }
}
