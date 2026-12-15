import Foundation
import UIKit
import AuthenticationServices
import UserNotifications

struct DoctorApplicationStatusResp: Codable {
    let status: String
    let name: String?
    let email: String?
}

final class DoctorNotificationManager: NSObject, UNUserNotificationCenterDelegate {
    static let shared = DoctorNotificationManager()
    
    func configure() {
        UNUserNotificationCenter.current().delegate = self
    }
    
    func requestAuthorization() async {
        _ = try? await UNUserNotificationCenter.current().requestAuthorization(options: [.alert, .sound, .badge])
    }
    
    // Permite que el Banner nativo con sonido aparezca arriba incluso con la app abierta en primer plano
    func userNotificationCenter(
        _ center: UNUserNotificationCenter,
        willPresent notification: UNNotification,
        withCompletionHandler completionHandler: @escaping (UNNotificationPresentationOptions) -> Void
    ) {
        completionHandler([.banner, .list, .sound])
    }
    
    @MainActor
    func triggerDecisionBanner(approved: Bool, doctorName: String) {
        let feedback = UINotificationFeedbackGenerator()
        feedback.notificationOccurred(approved ? .success : .warning)
        
        let content = UNMutableNotificationContent()
        if approved {
            content.title = "¡Solicitud Aprobada!"
            content.body = "Hola \(doctorName), el Administrador autorizó tu cuenta profesional. Ya puedes ingresar a Melascan Médico."
        } else {
            content.title = "Actualización de Solicitud"
            content.body = "Tu solicitud de acceso profesional fue revisada por Administración."
        }
        content.sound = .default
        
        let request = UNNotificationRequest(
            identifier: "melascan_doc_decision_\(UUID().uuidString)",
            content: content,
            trigger: nil
        )
        UNUserNotificationCenter.current().add(request)
    }
}

struct DoctorAuthCodeResp: Codable {
    let message: String
    let dev_code: String?
}

struct DoctorBiometricEnrollResp: Codable {
    let biometric_token: String
}

final class DoctorGoogleOAuthManager: NSObject, ASWebAuthenticationPresentationContextProviding {
    static let shared = DoctorGoogleOAuthManager()
    private var currentSession: ASWebAuthenticationSession?
    
    func presentationAnchor(for session: ASWebAuthenticationSession) -> ASPresentationAnchor {
        let scenes = UIApplication.shared.connectedScenes.compactMap { $0 as? UIWindowScene }
        if let keyWindow = scenes.flatMap({ $0.windows }).first(where: { $0.isKeyWindow }) {
            return keyWindow
        }
        return ASPresentationAnchor()
    }
    
    @MainActor
    func startFlow(url: URL, callbackScheme: String) async throws -> URL {
        try await withCheckedThrowingContinuation { continuation in
            let session = ASWebAuthenticationSession(
                url: url,
                callbackURLScheme: callbackScheme
            ) { [weak self] callbackURL, error in
                self?.currentSession = nil
                if let error = error as? ASWebAuthenticationSessionError,
                   error.code == .canceledLogin {
                    continuation.resume(throwing: NSError(
                        domain: "GoogleOAuth",
                        code: 1,
                        userInfo: [NSLocalizedDescriptionKey: "Cancelado"]
                    ))
                    return
                }
                if let error {
                    continuation.resume(throwing: error)
                    return
                }
                guard let callbackURL else {
                    continuation.resume(throwing: NSError(
                        domain: "GoogleOAuth",
                        code: 2,
                        userInfo: [NSLocalizedDescriptionKey: "No se recibió respuesta de Google."]
                    ))
                    return
                }
                continuation.resume(returning: callbackURL)
            }
            session.presentationContextProvider = self
            session.prefersEphemeralWebBrowserSession = false
            self.currentSession = session
            session.start()
        }
    }
}

struct APIDoctorSingleResponse: Codable {
    let token: String?
    let data: DoctorUser
    let message: String?
}

struct APIDashboardResponse: Codable {
    let data: APIDashboardPayload
}

struct APIDashboardPayload: Codable {
    let appointments: [DoctorAppointment]
}

struct APIAppointmentResp: Codable {
    let data: DoctorAppointment
}

struct APIPatientsListResp: Codable {
    let data: [ClinicalPatient]
}

struct APIPatientHistoryResp: Codable {
    let data: APIPatientHistoryPayload
}

struct APIPatientHistoryPayload: Codable {
    let patient: ClinicalPatient
    let evaluations: [PatientEvaluationRecord]
    let timeline: [ClinicalTimelineEntry]
    let attachments: [PatientAttachmentRecord]?
}

struct APIAttachmentSingleResp: Codable {
    let data: PatientAttachmentRecord
}

struct APISchedulesResp: Codable {
    let data: APISchedulesPayload
}

struct APISchedulesPayload: Codable {
    let schedules: [DoctorScheduleRecord]
    let absences: [DoctorAbsenceRecord]
}

struct APIErrorMsg: Codable {
    let message: String?
}

class DoctorAPIService: ObservableObject {
    static let shared = DoctorAPIService()
    
    @Published var baseURL: String = {
        #if DEBUG
        if let saved = UserDefaults.standard.string(forKey: "melascan_medico_api_url"),
           !saved.isEmpty,
           !saved.contains("192.168.0.232") {
            return saved
        }
        return "http://192.168.1.9:8000"
        #else
        return "https://api.melascan.com"
        #endif
    }() {
        didSet {
            UserDefaults.standard.set(baseURL, forKey: "melascan_medico_api_url")
        }
    }
    @Published var isBackendOnline: Bool = false
    @Published var recentServerURLs: [String] = {
        let key = "melascan_medico_recent_urls"
        let defaults = [
            "https://tri-walked-senators-prince.trycloudflare.com",
            "http://172.20.10.3:8000",
            "http://10.7.2.107:8000"
        ]
        let saved = UserDefaults.standard.stringArray(forKey: key) ?? []
        var merged = saved
        for item in defaults where !merged.contains(item) {
            merged.append(item)
        }
        return merged
    }()
    
    func selectServerURL(_ raw: String) {
        let cleaned = raw
            .trimmingCharacters(in: .whitespacesAndNewlines)
            .trimmingCharacters(in: CharacterSet(charactersIn: "/"))
        guard !cleaned.isEmpty else { return }
        baseURL = cleaned
        var list = recentServerURLs.filter { $0 != cleaned }
        list.insert(cleaned, at: 0)
        if list.count > 6 { list = Array(list.prefix(6)) }
        recentServerURLs = list
        UserDefaults.standard.set(list, forKey: "melascan_medico_recent_urls")
    }
    
    private let candidateURLs: [String] = {
        #if DEBUG
        return [
            "http://10.7.2.107:8000",
            "http://172.20.10.3:8000",
            "http://192.168.1.9:8000",
            "http://MacBook-Air-Jhoshuas.local:8000",
            "http://127.0.0.1:8081"
        ]
        #else
        return ["https://api.melascan.com"]
        #endif
    }()
    
    func request(
        path: String,
        method: String = "GET",
        body: [String: Any]? = nil,
        requiresAuth: Bool = true
    ) async throws -> Data {
        var urlsToTry = [baseURL]
        for candidate in candidateURLs where !urlsToTry.contains(candidate) {
            urlsToTry.append(candidate)
        }
        for base in urlsToTry {
            guard let url = URL(string: "\(base)\(path)") else { continue }
            var req = URLRequest(url: url)
            req.httpMethod = method
            req.timeoutInterval = 2.5
            req.setValue("application/json", forHTTPHeaderField: "Accept")
            req.setValue("application/json", forHTTPHeaderField: "Content-Type")
            
            if requiresAuth, let token = KeychainHelper.getToken() {
                req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
            }
            
            if let body = body {
                req.httpBody = try JSONSerialization.data(withJSONObject: body)
            }
            
            do {
                let (data, response) = try await URLSession.shared.data(for: req)
                guard let http = response as? HTTPURLResponse else { continue }
                await MainActor.run {
                    if !self.baseURL.hasPrefix("https://") {
                        self.baseURL = base
                    }
                    self.isBackendOnline = true
                }
                if (200...299).contains(http.statusCode) {
                    return data
                } else {
                    if http.statusCode == 401 && requiresAuth {
                        KeychainHelper.deleteToken()
                        NotificationCenter.default.post(name: NSNotification.Name("DoctorSessionExpired"), object: nil)
                    }
                    let err = try? JSONDecoder().decode(APIErrorMsg.self, from: data)
                    if err?.message == nil && (http.statusCode == 501 || http.statusCode == 404) {
                        continue
                    }
                    throw NSError(
                        domain: "DoctorAPI",
                        code: http.statusCode,
                        userInfo: [NSLocalizedDescriptionKey: err?.message ?? "Error HTTP \(http.statusCode)"]
                    )
                }
            } catch let apiErr as NSError where apiErr.domain == "DoctorAPI" {
                throw apiErr
            } catch {
                continue
            }
        }
        await MainActor.run {
            self.isBackendOnline = false
        }
        throw NSError(
            domain: "DoctorAPI",
            code: -1004,
            userInfo: [NSLocalizedDescriptionKey: "No se pudo conectar con el servidor de Melascan."]
        )
    }
    
    func downloadDocumentPdf(type: String, id: Int) async throws -> URL {
        let data = try await request(path: "/api/v1/mobile/doctor/documents/\(type)/\(id)/pdf")
        let tempURL = FileManager.default.temporaryDirectory.appendingPathComponent("Melascan_\(type)_\(id).pdf")
        try data.write(to: tempURL)
        return tempURL
    }
}
