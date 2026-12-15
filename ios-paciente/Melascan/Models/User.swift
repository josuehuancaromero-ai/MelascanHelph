import Foundation
import SwiftUI

struct User: Identifiable, Codable {
    var id: Int
    var name: String
    var email: String
    var role: String?
    var perfil: PatientProfile?
}

struct PatientProfile: Codable {
    var id: Int?
    var nombreCompleto: String
    var edad: Int
    var dondeNacio: String
    var ubicacionActual: String
    var plataforma: String
    var colorCabello: String
    var colorPiel: String
    var fechaRegistro: Date
    
    enum CodingKeys: String, CodingKey {
        case id
        case nombreCompleto = "nombre_completo"
        case edad
        case dondeNacio = "donde_nacio"
        case ubicacionActual = "ubicacion_actual"
        case plataforma
        case colorCabello = "color_cabello"
        case colorPiel = "color_piel"
        case fechaRegistro = "created_at"
    }
}

// MARK: - Catálogo Visual de Fototipos de Piel y Cabello (Fitzpatrick)

struct PhototypeOption: Identifiable, Equatable {
    let id: String
    let title: String
    let subtitle: String?
    let primaryColor: Color
    let secondaryColor: Color?
    let borderColor: Color?
}

enum PhototypeCatalog {
    static let skinTones: [PhototypeOption] = [
        PhototypeOption(
            id: "Muy Clara",
            title: "Muy Clara",
            subtitle: "Alta sensibilidad",
            primaryColor: Color(red: 253/255, green: 240/255, blue: 230/255), // #FDF0E6
            secondaryColor: nil,
            borderColor: Color(white: 0.85)
        ),
        PhototypeOption(
            id: "Trigueña",
            title: "Trigueña",
            subtitle: "Sensibilidad media",
            primaryColor: Color(red: 243/255, green: 211/255, blue: 184/255), // #F3D3B8
            secondaryColor: nil,
            borderColor: nil
        ),
        PhototypeOption(
            id: "Morena",
            title: "Morena",
            subtitle: "Fototipo intermedio",
            primaryColor: Color(red: 198/255, green: 134/255, blue: 66/255),  // #C68642
            secondaryColor: nil,
            borderColor: nil
        ),
        PhototypeOption(
            id: "Oscura",
            title: "Oscura",
            subtitle: "Alta protección",
            primaryColor: Color(red: 141/255, green: 85/255, blue: 36/255),   // #8D5524
            secondaryColor: nil,
            borderColor: nil
        )
    ]
    
    static let hairColors: [PhototypeOption] = [
        PhototypeOption(
            id: "Negro",
            title: "Negro",
            subtitle: nil,
            primaryColor: Color(red: 26/255, green: 26/255, blue: 26/255),    // #1A1A1A
            secondaryColor: nil,
            borderColor: nil
        ),
        PhototypeOption(
            id: "Castaño",
            title: "Castaño",
            subtitle: nil,
            primaryColor: Color(red: 74/255, green: 46/255, blue: 27/255),    // #4A2E1B
            secondaryColor: nil,
            borderColor: nil
        ),
        PhototypeOption(
            id: "Rubio / Pelirrojo",
            title: "Rubio / Pelirrojo",
            subtitle: nil,
            primaryColor: Color(red: 212/255, green: 163/255, blue: 89/255),  // #D4A359
            secondaryColor: Color(red: 184/255, green: 74/255, blue: 40/255), // #B84A28
            borderColor: nil
        ),
        PhototypeOption(
            id: "Cano / Gris",
            title: "Cano / Gris",
            subtitle: nil,
            primaryColor: Color(red: 158/255, green: 158/255, blue: 158/255), // #9E9E9E
            secondaryColor: nil,
            borderColor: nil
        )
    ]
    
    static func skinColor(for name: String) -> Color {
        skinTones.first(where: { name.localizedCaseInsensitiveContains($0.id) })?.primaryColor
            ?? Color(red: 243/255, green: 211/255, blue: 184/255)
    }
    
    static func hairColor(for name: String) -> Color {
        hairColors.first(where: { name.localizedCaseInsensitiveContains($0.id) })?.primaryColor
            ?? Color(red: 74/255, green: 46/255, blue: 27/255)
    }
}
