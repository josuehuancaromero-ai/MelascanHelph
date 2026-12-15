import SwiftUI

enum AppTheme {
    // Paleta clínica unificada: Azul Cobalto Médico & Teal Dermatológico
    static let primary = Color(red: 0.08, green: 0.45, blue: 0.66)       // #1473A8 Azul clínico principal
    static let primaryDark = Color(red: 0.04, green: 0.25, blue: 0.41)   // #0A4069 Azul profundo
    static let primaryLight = Color(red: 0.91, green: 0.96, blue: 0.99)  // #E8F5FC Celeste suave
    
    static let accent = Color(red: 0.13, green: 0.65, blue: 0.62)        // #21A69E Turquesa médico
    static let coral = Color(red: 0.89, green: 0.29, blue: 0.33)         // #E34A54 Coral clínico suave
    static let coralDark = Color(red: 0.72, green: 0.18, blue: 0.24)     // #B82E3D
    
    // Fondos suaves
    static let background = Color(red: 0.95, green: 0.97, blue: 0.99)    // #F2F7FC Gris azulado limpio
    static let cardBackground = Color(UIColor.secondarySystemGroupedBackground)
    static let subtleBorder = Color.black.opacity(0.05)
    
    // Gradientes armónicos
    static let heroGradient = LinearGradient(
        colors: [primary, primaryDark],
        startPoint: .topLeading,
        endPoint: .bottomTrailing
    )
    
    static let accentGradient = LinearGradient(
        colors: [accent, primary],
        startPoint: .topLeading,
        endPoint: .bottomTrailing
    )
    
    static let warmMedicalGradient = LinearGradient(
        colors: [Color(red: 0.14, green: 0.39, blue: 0.58), Color(red: 0.07, green: 0.24, blue: 0.38)],
        startPoint: .topLeading,
        endPoint: .bottomTrailing
    )
    
    // Colores semánticos para niveles de riesgo
    static let riskLow = Color(red: 0.13, green: 0.65, blue: 0.42)       // #21A66B Verde esmeralda
    static let riskModerate = Color(red: 0.93, green: 0.56, blue: 0.12)  // #ED8F1F Ámbar cálido
    static let riskHigh = Color(red: 0.88, green: 0.24, blue: 0.28)      // #E03D47 Rojo clínico
    
    static func riskColor(for level: String) -> Color {
        switch level.lowercased() {
        case "alto": return riskHigh
        case "moderado": return riskModerate
        default: return riskLow
        }
    }
}

struct ClinicalCardModifier: ViewModifier {
    var cornerRadius: CGFloat = 18
    var borderColor: Color = AppTheme.subtleBorder
    
    func body(content: Content) -> some View {
        content
            .background(AppTheme.cardBackground)
            .cornerRadius(cornerRadius)
            .overlay(
                RoundedRectangle(cornerRadius: cornerRadius)
                    .stroke(borderColor, lineWidth: 1)
            )
            .shadow(color: Color.black.opacity(0.035), radius: 10, x: 0, y: 4)
    }
}

extension View {
    func clinicalCard(cornerRadius: CGFloat = 18, borderColor: Color = AppTheme.subtleBorder) -> some View {
        modifier(ClinicalCardModifier(cornerRadius: cornerRadius, borderColor: borderColor))
    }
}

// MARK: - Almacenamiento ligero de foto de avatar y Botón Circular de Perfil (1 toque, estilo Apple Podcasts)

final class AvatarStore: ObservableObject {
    static let shared = AvatarStore()
    @Published private var cache: [Int: UIImage] = [:]
    
    private init() {}
    
    private func fileURL(for userId: Int) -> URL {
        let docs = FileManager.default.urls(for: .documentDirectory, in: .userDomainMask)[0]
        return docs.appendingPathComponent("patient_avatar_\(userId).jpg")
    }
    
    func avatarImage(for userId: Int) -> UIImage? {
        if let img = cache[userId] { return img }
        let url = fileURL(for: userId)
        if let data = try? Data(contentsOf: url), let img = UIImage(data: data) {
            DispatchQueue.main.async {
                self.cache[userId] = img
            }
            return img
        }
        return nil
    }
    
    func saveAvatar(_ image: UIImage, for userId: Int) {
        cache[userId] = image
        if let data = image.jpegData(compressionQuality: 0.82) {
            try? data.write(to: fileURL(for: userId), options: .atomic)
        }
    }
}

struct ProfileAvatarButton: View {
    @EnvironmentObject var authVM: AuthViewModel
    @ObservedObject private var avatarStore = AvatarStore.shared
    
    private var displayName: String {
        authVM.currentUser?.perfil?.nombreCompleto ?? authVM.currentUser?.name ?? "P"
    }
    
    var body: some View {
        Button {
            NotificationCenter.default.post(name: NSNotification.Name("MelascanOpenProfile"), object: nil)
        } label: {
            ZStack {
                if let userId = authVM.currentUser?.id,
                   let uiImage = avatarStore.avatarImage(for: userId) {
                    Image(uiImage: uiImage)
                        .resizable()
                        .scaledToFill()
                        .frame(width: 34, height: 34)
                        .clipShape(Circle())
                } else {
                    Circle()
                        .fill(AppTheme.heroGradient)
                        .frame(width: 34, height: 34)
                    Text(String(displayName.prefix(1)).uppercased())
                        .font(.system(size: 14, weight: .heavy, design: .rounded))
                        .foregroundColor(.white)
                }
            }
            .overlay(
                Circle()
                    .stroke(AppTheme.primary.opacity(0.25), lineWidth: 1.5)
            )
            .shadow(color: .black.opacity(0.10), radius: 3, x: 0, y: 1)
        }
        .buttonStyle(.plain)
        .accessibilityLabel("Mi Perfil")
    }
}
