import SwiftUI

enum AdminTheme {
    // Paleta ejecutiva oficial de admin-login.blade.php (#172b4d -> #344563)
    static let navyDark = Color(red: 23/255, green: 43/255, blue: 77/255)    // #172B4D
    static let slateBlue = Color(red: 52/255, green: 69/255, blue: 99/255)   // #344563
    static let primary = Color(red: 30/255, green: 64/255, blue: 122/255)    // #1E407A
    static let primaryLight = Color(red: 237/255, green: 242/255, blue: 249/255)
    
    static let background = Color(red: 244/255, green: 246/255, blue: 250/255)
    static let cardBackground = Color(UIColor.secondarySystemGroupedBackground)
    static let border = Color(red: 226/255, green: 232/255, blue: 240/255)
    
    static let headerGradient = LinearGradient(
        colors: [navyDark, slateBlue],
        startPoint: .topLeading,
        endPoint: .bottomTrailing
    )
    
    // Semáforo de verificación
    static let approvedGreen = Color(red: 16/255, green: 158/255, blue: 98/255)
    static let pendingAmber = Color(red: 224/255, green: 136/255, blue: 18/255)
    static let rejectedRed = Color(red: 214/255, green: 48/255, blue: 62/255)
    
    static func statusColor(for status: String) -> Color {
        switch status.lowercased() {
        case "approved": return approvedGreen
        case "rejected": return rejectedRed
        default: return pendingAmber
        }
    }
    
    static func statusLabel(for status: String) -> String {
        switch status.lowercased() {
        case "approved": return "Autorizado"
        case "rejected": return "Rechazado"
        default: return "Pendiente"
        }
    }
}
