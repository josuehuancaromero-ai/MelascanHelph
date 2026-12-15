import SwiftUI

enum DoctorTheme {
    // Paleta oficial de specialist/index.blade.php (--sp-ink: #172b3d, --sp-blue: #1767a5, sidebar: #142a3d)
    static let ink = Color(red: 23/255, green: 43/255, blue: 61/255)         // #172B3D
    static let sidebarNavy = Color(red: 20/255, green: 42/255, blue: 61/255) // #142A3D
    static let primary = Color(red: 23/255, green: 103/255, blue: 165/255)   // #1767A5
    static let primaryLight = Color(red: 238/255, green: 245/255, blue: 250/255) // #EEF5FA
    static let accentTeal = Color(red: 20/255, green: 148/255, blue: 142/255)
    
    static let background = Color(red: 244/255, green: 247/255, blue: 251/255) // #F4F7FB
    static let cardBackground = Color(UIColor.secondarySystemGroupedBackground)
    static let lineBorder = Color(red: 229/255, green: 237/255, blue: 243/255) // #E5EDF3
    
    static let headerGradient = LinearGradient(
        colors: [
            Color(red: 20/255, green: 52/255, blue: 82/255),  // #143452
            Color(red: 32/255, green: 102/255, blue: 152/255) // #206698
        ],
        startPoint: .topLeading,
        endPoint: .bottomTrailing
    )
    
    // Semáforo clínico
    static let statusPending = Color(red: 0.92, green: 0.54, blue: 0.12)
    static let statusTriage = Color(red: 0.16, green: 0.52, blue: 0.82)
    static let statusWaiting = Color(red: 0.55, green: 0.32, blue: 0.78)
    static let statusInConsult = Color(red: 0.09, green: 0.62, blue: 0.58)
    static let statusFinished = Color(red: 0.15, green: 0.66, blue: 0.40)
    static let statusCancelled = Color(red: 0.86, green: 0.24, blue: 0.28)
    
    static func statusColor(for status: String) -> Color {
        switch status {
        case "Pendiente": return statusPending
        case "EnTriaje": return statusTriage
        case "EsperandoDoctor": return statusWaiting
        case "EnConsulta": return statusInConsult
        case "Finalizada": return statusFinished
        case "Cancelada", "NoAsistio": return statusCancelled
        default: return primary
        }
    }
    
    static func displayStatus(_ status: String) -> String {
        switch status {
        case "Pendiente": return "Pendiente"
        case "EnTriaje": return "En triaje"
        case "EsperandoDoctor": return "En espera"
        case "EnConsulta": return "En consulta"
        case "Finalizada": return "Atendido"
        case "Cancelada": return "Cancelada"
        case "NoAsistio": return "No asistió"
        default: return status
        }
    }
    
    static func riskColor(for level: String) -> Color {
        switch level.lowercased() {
        case "alto": return statusCancelled
        case "moderado": return statusPending
        default: return statusFinished
        }
    }
}

struct DoctorCardModifier: ViewModifier {
    var cornerRadius: CGFloat = 18
    var borderColor: Color = DoctorTheme.lineBorder
    
    func body(content: Content) -> some View {
        content
            .background(DoctorTheme.cardBackground)
            .cornerRadius(cornerRadius)
            .overlay(
                RoundedRectangle(cornerRadius: cornerRadius)
                    .stroke(borderColor, lineWidth: 1)
            )
            .shadow(color: Color.black.opacity(0.03), radius: 9, x: 0, y: 4)
    }
}

extension View {
    func doctorCard(cornerRadius: CGFloat = 18, borderColor: Color = DoctorTheme.lineBorder) -> some View {
        modifier(DoctorCardModifier(cornerRadius: cornerRadius, borderColor: borderColor))
    }
}

// MARK: - Almacenamiento ligero de avatar y Botón Circular de Perfil Médico (1 toque, estilo Apple Podcasts)

final class DoctorAvatarStore: ObservableObject {
    static let shared = DoctorAvatarStore()
    @Published private var cache: [Int: UIImage] = [:]
    
    private init() {}
    
    private func fileURL(for doctorId: Int) -> URL {
        let docs = FileManager.default.urls(for: .documentDirectory, in: .userDomainMask)[0]
        return docs.appendingPathComponent("doctor_avatar_\(doctorId).jpg")
    }
    
    func avatarImage(for doctorId: Int) -> UIImage? {
        if let img = cache[doctorId] { return img }
        let url = fileURL(for: doctorId)
        if let data = try? Data(contentsOf: url), let img = UIImage(data: data) {
            DispatchQueue.main.async {
                self.cache[doctorId] = img
            }
            return img
        }
        return nil
    }
    
    func saveAvatar(_ image: UIImage, for doctorId: Int) {
        cache[doctorId] = image
        if let data = image.jpegData(compressionQuality: 0.82) {
            try? data.write(to: fileURL(for: doctorId), options: .atomic)
        }
    }
}

struct DoctorAvatarButton: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
    @ObservedObject private var avatarStore = DoctorAvatarStore.shared
    
    private var initial: String {
        String((vm.currentDoctor?.name ?? "D").prefix(1)).uppercased()
    }
    
    var body: some View {
        Button {
            NotificationCenter.default.post(name: NSNotification.Name("MelascanDoctorOpenProfile"), object: nil)
        } label: {
            ZStack {
                if let docId = vm.currentDoctor?.id,
                   let uiImage = avatarStore.avatarImage(for: docId) {
                    Image(uiImage: uiImage)
                        .resizable()
                        .scaledToFill()
                        .frame(width: 34, height: 34)
                        .clipShape(Circle())
                } else {
                    Circle()
                        .fill(DoctorTheme.headerGradient)
                        .frame(width: 34, height: 34)
                    Text(initial)
                        .font(.system(size: 14, weight: .heavy, design: .rounded))
                        .foregroundColor(.white)
                }
            }
            .overlay(
                Circle()
                    .stroke(DoctorTheme.primary.opacity(0.28), lineWidth: 1.5)
            )
            .shadow(color: .black.opacity(0.10), radius: 3, x: 0, y: 1)
        }
        .buttonStyle(.plain)
        .accessibilityLabel("Mi Perfil Profesional")
    }
}
