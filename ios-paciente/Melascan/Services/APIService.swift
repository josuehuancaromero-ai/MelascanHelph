import Foundation
import UIKit
import AuthenticationServices
import LocalAuthentication
import UserNotifications

final class PatientNotificationManager: NSObject, UNUserNotificationCenterDelegate {
    static let shared = PatientNotificationManager()
    
    func configure() {
        UNUserNotificationCenter.current().delegate = self
    }
    
    func userNotificationCenter(
        _ center: UNUserNotificationCenter,
        willPresent notification: UNNotification,
        withCompletionHandler completionHandler: @escaping (UNNotificationPresentationOptions) -> Void
    ) {
        completionHandler([.banner, .list, .sound])
    }
    
    @MainActor
    func triggerAppointmentBookedBanner(doctorName: String, date: Date) {
        let feedback = UINotificationFeedbackGenerator()
        feedback.notificationOccurred(.success)
        
        let formatted = date.formatted(.dateTime.day().month(.abbreviated).hour().minute().locale(Locale(identifier: "es_BO")))
        
        Task {
            _ = try? await UNUserNotificationCenter.current().requestAuthorization(options: [.alert, .sound, .badge])
            let content = UNMutableNotificationContent()
            content.title = "¡Cita ya hecha!"
            content.body = "Tu cita con \(doctorName) para el \(formatted) ya quedó agendada."
            content.sound = .default
            
            let req = UNNotificationRequest(
                identifier: "melascan_appt_\(UUID().uuidString)",
                content: content,
                trigger: nil
            )
            try? await UNUserNotificationCenter.current().add(req)
        }
    }
}

struct AuthCodeSendResponse: Codable {
    let message: String
    let dev_code: String?
}

struct BiometricEnrollResponse: Codable {
    let biometric_token: String
}

final class GoogleOAuthSessionManager: NSObject, ASWebAuthenticationPresentationContextProviding {
    static let shared = GoogleOAuthSessionManager()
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

enum PatientBiometricAuth {
    static func authenticate(reason: String = "Inicia sesión rápidamente en Melascan") async -> Bool {
        let context = LAContext()
        var error: NSError?
        guard context.canEvaluatePolicy(.deviceOwnerAuthentication, error: &error) else {
            return false
        }
        return await withCheckedContinuation { continuation in
            context.evaluatePolicy(.deviceOwnerAuthentication, localizedReason: reason) { success, _ in
                continuation.resume(returning: success)
            }
        }
    }
}

struct MobileDoctorDTO: Identifiable, Codable, Hashable {
    let id: Int
    let name: String
    let specialty: String
    let specialties: [String]?
    let city: String?
    let modality: String?
}

struct NearbyHospitalDTO: Identifiable, Codable {
    let nombre: String
    let direccion: String?
    let telefono: String?
    let latitud: Double
    let longitud: Double
    let distancia_km: Double?
    
    var id: String { "\(nombre)_\(latitud)_\(longitud)" }
}

struct NearbyHospitalsResponse: Codable {
    let status: String
    let hospitales: [NearbyHospitalDTO]
}

struct APIUserResponse: Codable {
    let token: String?
    let data: APIUserDTO
}

struct APIUserDTO: Codable {
    let id: Int
    let name: String
    let email: String
    let role: String?
    let perfil: APIPerfilDTO?
}

struct APIPerfilDTO: Codable {
    let id: Int?
    let nombre_completo: String
    let edad: Int
    let donde_nacio: String
    let ubicacion_actual: String
    let plataforma: String
    let color_cabello: String
    let color_piel: String
    let created_at: String?
}

struct APIEvaluationsListResponse: Codable {
    let data: [APIEvaluationDTO]
}

struct APIEvaluationSingleResponse: Codable {
    let data: APIEvaluationDTO
}

struct APIEvaluationDTO: Codable {
    let id: Int
    let user_id: Int
    let nombre_paciente: String?
    let asimetria: Int
    let bordes: Int
    let color: Int
    let diametro: Int
    let evolucion: Int
    let sintomas_alarma: Int?
    let antecedentes_familiares: Int?
    let ubicacion_anatomica: String?
    let color_piel: String?
    let color_cabello: String?
    let puntaje_total: Double
    let nivel_riesgo: String
    let ia2_status: String?
    let image_path: String?
    let image_base64: String?
    let created_at: String?
    let evolution_photos: [APIEvolutionPhotoDTO]?
}

struct APIEvolutionPhotoSingleResponse: Codable {
    let data: APIEvolutionPhotoDTO
}

struct APIEvolutionPhotoDTO: Codable {
    let id: Int
    let patient_id: Int
    let evaluation_id: Int?
    let image_path: String
    let lesion_area: String
    let notes: String?
    let recorded_at: String
    let image_base64: String?
}

struct APIDoctorsListResponse: Codable {
    let data: [MobileDoctorDTO]
}

struct APIAppointmentsListResponse: Codable {
    let data: [Appointment]
}

struct APIAppointmentSingleResponse: Codable {
    let data: Appointment
}

struct APIErrorResponse: Codable {
    let message: String?
}

class APIService: ObservableObject {
    static let shared = APIService()
    
    @Published var baseURL: String {
        didSet {
            UserDefaults.standard.set(baseURL, forKey: "melascan_api_url")
        }
    }
    @Published var isConnectedToBackend: Bool = false
    @Published var recentServerURLs: [String] = {
        let key = "melascan_patient_recent_urls"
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
        UserDefaults.standard.set(list, forKey: "melascan_patient_recent_urls")
    }
    
    private let candidateBaseURLs: [String] = {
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
    
    init() {
        #if DEBUG
        let saved = UserDefaults.standard.string(forKey: "melascan_api_url")
        if let saved, !saved.contains("localhost"), !saved.contains("127.0.0.1"), !saved.contains("192.168.0.232") {
            self.baseURL = saved
        } else {
            self.baseURL = "http://192.168.1.9:8000"
        }
        #else
        self.baseURL = "https://api.melascan.com"
        #endif
    }
    
    // MARK: - Helper HTTP Request autenticado con Bearer Token en Keychain
    
    private func performRequest(
        path: String,
        method: String = "GET",
        bodyDict: [String: Any]? = nil,
        requiresAuth: Bool = true
    ) async throws -> Data {
        var urlsToTry = [baseURL]
        for candidate in candidateBaseURLs where !urlsToTry.contains(candidate) {
            urlsToTry.append(candidate)
        }
        
        for candidateBase in urlsToTry {
            guard let url = URL(string: "\(candidateBase)\(path)") else { continue }
            var request = URLRequest(url: url)
            request.httpMethod = method
            request.timeoutInterval = 2.5
            request.setValue("application/json", forHTTPHeaderField: "Accept")
            request.setValue("application/json", forHTTPHeaderField: "Content-Type")
            
            if requiresAuth, let token = KeychainHelper.getToken() {
                request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
            }
            
            if let bodyDict = bodyDict {
                request.httpBody = try JSONSerialization.data(withJSONObject: bodyDict)
            }
            
            do {
                let (data, response) = try await URLSession.shared.data(for: request)
                guard let http = response as? HTTPURLResponse else { continue }
                
                await MainActor.run {
                    if candidateBase != self.baseURL && !self.baseURL.hasPrefix("https://") {
                        self.baseURL = candidateBase
                    }
                    self.isConnectedToBackend = true
                }
                
                if (200...299).contains(http.statusCode) {
                    return data
                } else {
                    if http.statusCode == 401 && requiresAuth {
                        KeychainHelper.deleteToken()
                        NotificationCenter.default.post(name: NSNotification.Name("MelascanSessionExpired"), object: nil)
                    }
                    let apiErr = try? JSONDecoder().decode(APIErrorResponse.self, from: data)
                    if apiErr?.message == nil && (http.statusCode == 501 || http.statusCode == 404) {
                        continue
                    }
                    let msg = apiErr?.message ?? "Error del servidor (HTTP \(http.statusCode))"
                    throw NSError(domain: "MelascanAPI", code: http.statusCode, userInfo: [NSLocalizedDescriptionKey: msg])
                }
            } catch let error as NSError where error.domain == "MelascanAPI" {
                throw error
            } catch {
                continue
            }
        }
        
        await MainActor.run {
            self.isConnectedToBackend = false
        }
        throw NSError(
            domain: "MelascanAPI",
            code: -1004,
            userInfo: [NSLocalizedDescriptionKey: "No se pudo conectar con el servidor de Melascan. Verifica que el servidor esté encendido."]
        )
    }
    
    // MARK: - Auth & Perfil (Bearer Token)
    
    func register(name: String, email: String, password: String) async throws -> User {
        let data = try await performRequest(
            path: "/api/v1/mobile/register",
            method: "POST",
            bodyDict: [
                "name": name,
                "email": email,
                "password": password
            ],
            requiresAuth: false
        )
        let decoded = try JSONDecoder().decode(APIUserResponse.self, from: data)
        if let token = decoded.token {
            KeychainHelper.saveToken(token)
        }
        return mapDTOToUser(decoded.data)
    }
    
    func login(email: String, password: String) async throws -> User {
        let data = try await performRequest(
            path: "/api/v1/mobile/login",
            method: "POST",
            bodyDict: [
                "email": email,
                "password": password
            ],
            requiresAuth: false
        )
        let decoded = try JSONDecoder().decode(APIUserResponse.self, from: data)
        if let token = decoded.token {
            KeychainHelper.saveToken(token)
        }
        return mapDTOToUser(decoded.data)
    }
    
    func fetchMe() async throws -> User {
        let data = try await performRequest(path: "/api/v1/mobile/me")
        let decoded = try JSONDecoder().decode(APIUserResponse.self, from: data)
        return mapDTOToUser(decoded.data)
    }
    
    func logout() async {
        _ = try? await performRequest(path: "/api/v1/mobile/logout", method: "POST", bodyDict: [:])
        KeychainHelper.deleteToken()
    }
    
    // MARK: - Google OAuth 2.0, Código Rápido OTP, Recuperación y Face ID
    
    func completeGoogleToken(_ token: String) async throws -> User {
        KeychainHelper.saveToken(token)
        return try await fetchMe()
    }
    
    func enrollBiometricToken() async throws -> String {
        let data = try await performRequest(
            path: "/api/v1/mobile/auth/biometric-enroll",
            method: "POST",
            bodyDict: [:]
        )
        let decoded = try JSONDecoder().decode(BiometricEnrollResponse.self, from: data)
        return decoded.biometric_token
    }
    
    func loginWithBiometricToken(_ biometricToken: String) async throws -> User {
        let data = try await performRequest(
            path: "/api/v1/mobile/auth/biometric-login",
            method: "POST",
            bodyDict: [
                "biometric_token": biometricToken,
                "role": "patient"
            ],
            requiresAuth: false
        )
        let decoded = try JSONDecoder().decode(APIUserResponse.self, from: data)
        if let token = decoded.token {
            KeychainHelper.saveToken(token)
        }
        return mapDTOToUser(decoded.data)
    }
    
    func sendLoginOtp(email: String) async throws -> AuthCodeSendResponse {
        let data = try await performRequest(
            path: "/api/v1/mobile/auth/otp/send",
            method: "POST",
            bodyDict: ["email": email, "role": "patient"],
            requiresAuth: false
        )
        return try JSONDecoder().decode(AuthCodeSendResponse.self, from: data)
    }
    
    func verifyLoginOtp(email: String, code: String) async throws -> User {
        let data = try await performRequest(
            path: "/api/v1/mobile/auth/otp/verify",
            method: "POST",
            bodyDict: ["email": email, "code": code, "role": "patient"],
            requiresAuth: false
        )
        let decoded = try JSONDecoder().decode(APIUserResponse.self, from: data)
        if let token = decoded.token {
            KeychainHelper.saveToken(token)
        }
        return mapDTOToUser(decoded.data)
    }
    
    func sendPasswordResetCode(email: String) async throws -> AuthCodeSendResponse {
        let data = try await performRequest(
            path: "/api/v1/mobile/auth/password/send-code",
            method: "POST",
            bodyDict: ["email": email, "role": "patient"],
            requiresAuth: false
        )
        return try JSONDecoder().decode(AuthCodeSendResponse.self, from: data)
    }
    
    func resetPassword(email: String, code: String, newPassword: String) async throws -> String {
        let data = try await performRequest(
            path: "/api/v1/mobile/auth/password/reset",
            method: "POST",
            bodyDict: [
                "email": email,
                "code": code,
                "password": newPassword,
                "role": "patient"
            ],
            requiresAuth: false
        )
        let decoded = try JSONDecoder().decode(AuthCodeSendResponse.self, from: data)
        return decoded.message
    }
    
    func saveProfile(
        nombreCompleto: String,
        edad: Int,
        dondeNacio: String,
        ubicacionActual: String,
        plataforma: String,
        colorCabello: String,
        colorPiel: String
    ) async throws -> User {
        let data = try await performRequest(
            path: "/api/v1/mobile/profile",
            method: "POST",
            bodyDict: [
                "nombre_completo": nombreCompleto,
                "edad": edad,
                "donde_nacio": dondeNacio,
                "ubicacion_actual": ubicacionActual,
                "plataforma": plataforma,
                "color_cabello": colorCabello,
                "color_piel": colorPiel
            ]
        )
        let decoded = try JSONDecoder().decode(APIUserResponse.self, from: data)
        return mapDTOToUser(decoded.data)
    }
    
    // MARK: - Evaluaciones, IA2 y PDF de Seguimiento
    
    func fetchEvaluations() async throws -> (evaluations: [Evaluation], photos: [EvolutionPhoto]) {
        let data = try await performRequest(path: "/api/v1/mobile/evaluations")
        let decoded = try JSONDecoder().decode(APIEvaluationsListResponse.self, from: data)
        
        var evals: [Evaluation] = []
        var allPhotos: [EvolutionPhoto] = []
        
        for dto in decoded.data {
            let (ev, photos) = mapDTOToEvaluation(dto)
            evals.append(ev)
            allPhotos.append(contentsOf: photos)
        }
        return (evals, allPhotos)
    }
    
    func submitEvaluation(evaluation: Evaluation, image: UIImage?) async throws -> Evaluation {
        var payload: [String: Any] = [
            "nombre_paciente": evaluation.nombrePaciente,
            "asimetria": evaluation.asimetria,
            "bordes": evaluation.bordes,
            "color": evaluation.color,
            "diametro": evaluation.diametro,
            "evolucion": evaluation.evolucion,
            "sintomas_alarma": evaluation.sintomasAlarma,
            "antecedentes_familiares": evaluation.antecedentesFamiliares,
            "ubicacion_anatomica": evaluation.ubicacionAnatomica,
            "color_piel": evaluation.colorPiel,
            "color_cabello": evaluation.colorCabello
        ]
        
        if let image = image, let jpeg = image.jpegData(compressionQuality: 0.7) {
            payload["image_base64"] = jpeg.base64EncodedString()
        }
        
        let data = try await performRequest(
            path: "/api/v1/mobile/evaluations",
            method: "POST",
            bodyDict: payload
        )
        let decoded = try JSONDecoder().decode(APIEvaluationSingleResponse.self, from: data)
        var (savedEval, _) = mapDTOToEvaluation(decoded.data)
        if savedEval.localImageData == nil, let image = image {
            savedEval.localImageData = image.jpegData(compressionQuality: 0.7)
        }
        return savedEval
    }
    
    func fetchSeguimientoPdf() async throws -> URL {
        let data = try await performRequest(path: "/api/v1/mobile/seguimiento/pdf")
        let tempURL = FileManager.default.temporaryDirectory.appendingPathComponent("Seguimiento_Melascan.pdf")
        try data.write(to: tempURL)
        return tempURL
    }
    
    func uploadEvolutionPhoto(evaluationId: Int, image: UIImage?, caption: String) async throws -> EvolutionPhoto {
        var payload: [String: Any] = [
            "evaluation_id": evaluationId,
            "caption": caption
        ]
        if let image = image, let jpeg = image.jpegData(compressionQuality: 0.7) {
            payload["image_base64"] = jpeg.base64EncodedString()
        }
        
        let data = try await performRequest(
            path: "/api/v1/mobile/evolution-photos",
            method: "POST",
            bodyDict: payload
        )
        let decoded = try JSONDecoder().decode(APIEvolutionPhotoSingleResponse.self, from: data)
        let dto = decoded.data
        return EvolutionPhoto(
            id: dto.id,
            patientId: dto.patient_id,
            evaluationId: dto.evaluation_id,
            imagePath: dto.image_path,
            lesionArea: dto.lesion_area,
            notes: dto.notes,
            recordedAt: dto.recorded_at,
            evolutionDiffPercentage: nil,
            localImageData: image?.jpegData(compressionQuality: 0.7)
        )
    }
    
    // MARK: - Médicos, Citas y Hospitales Cercanos
    
    func fetchDoctors() async throws -> [MobileDoctorDTO] {
        let data = try await performRequest(path: "/api/v1/mobile/doctors")
        let decoded = try JSONDecoder().decode(APIDoctorsListResponse.self, from: data)
        return decoded.data
    }
    
    func fetchAppointments() async throws -> [Appointment] {
        let data = try await performRequest(path: "/api/v1/mobile/appointments")
        let decoded = try JSONDecoder().decode(APIAppointmentsListResponse.self, from: data)
        return decoded.data
    }
    
    func storeAppointment(doctorId: Int?, doctorName: String, specialty: String, date: Date, reason: String) async throws -> Appointment {
        let formatter = ISO8601DateFormatter()
        var payload: [String: Any] = [
            "doctor_name": doctorName,
            "specialty": specialty,
            "starts_at": formatter.string(from: date),
            "reason": reason
        ]
        if let doctorId = doctorId {
            payload["doctor_id"] = doctorId
        }
        
        let data = try await performRequest(
            path: "/api/v1/mobile/appointments",
            method: "POST",
            bodyDict: payload
        )
        let decoded = try JSONDecoder().decode(APIAppointmentSingleResponse.self, from: data)
        return decoded.data
    }
    
    func fetchNearbyHospitals(lat: Double, lng: Double, radioKm: Double = 25) async throws -> [NearbyHospitalDTO] {
        let data = try await performRequest(
            path: "/api/v1/hospitales/cercanos?lat=\(lat)&lng=\(lng)&radio_km=\(radioKm)",
            requiresAuth: false
        )
        let decoded = try JSONDecoder().decode(NearbyHospitalsResponse.self, from: data)
        return decoded.hospitales
    }
    
    // MARK: - Mappers
    
    private func mapDTOToUser(_ dto: APIUserDTO) -> User {
        var perfil: PatientProfile? = nil
        if let p = dto.perfil {
            let isoFormatter = ISO8601DateFormatter()
            let date = p.created_at.flatMap { isoFormatter.date(from: $0) } ?? Date()
            perfil = PatientProfile(
                id: p.id,
                nombreCompleto: p.nombre_completo,
                edad: p.edad,
                dondeNacio: p.donde_nacio,
                ubicacionActual: p.ubicacion_actual,
                plataforma: p.plataforma,
                colorCabello: p.color_cabello,
                colorPiel: p.color_piel,
                fechaRegistro: date
            )
        }
        return User(
            id: dto.id,
            name: dto.name,
            email: dto.email,
            role: dto.role,
            perfil: perfil
        )
    }
    
    private func mapDTOToEvaluation(_ dto: APIEvaluationDTO) -> (Evaluation, [EvolutionPhoto]) {
        let isoFormatter = ISO8601DateFormatter()
        isoFormatter.formatOptions = [.withInternetDateTime, .withFractionalSeconds]
        let fallbackFormatter = ISO8601DateFormatter()
        
        let createdDate = dto.created_at.flatMap {
            isoFormatter.date(from: $0) ?? fallbackFormatter.date(from: $0)
        } ?? Date()
        
        var eval = Evaluation()
        eval.id = dto.id
        eval.userId = dto.user_id
        eval.nombrePaciente = dto.nombre_paciente ?? ""
        eval.asimetria = dto.asimetria
        eval.bordes = dto.bordes
        eval.color = dto.color
        eval.diametro = dto.diametro
        eval.evolucion = dto.evolucion
        eval.sintomasAlarma = dto.sintomas_alarma ?? 0
        eval.antecedentesFamiliares = dto.antecedentes_familiares ?? 0
        eval.ubicacionAnatomica = dto.ubicacion_anatomica ?? "Torso / Espalda"
        eval.colorPiel = dto.color_piel ?? "Trigueña"
        eval.colorCabello = dto.color_cabello ?? "Negro"
        eval.puntajeTotal = dto.puntaje_total
        eval.nivelRiesgo = dto.nivel_riesgo
        eval.ia2Status = dto.ia2_status
        eval.imagePath = dto.image_path
        eval.createdAt = createdDate
        
        if let b64 = dto.image_base64, let imgData = Data(base64Encoded: b64) {
            eval.localImageData = imgData
        }
        
        let calc = RiskCalculator.calcular(evaluation: eval)
        eval.puntajeBase = calc.puntajeBase
        eval.factorClinico = calc.factorClinico
        eval.factorFototipo = calc.factorFototipo
        
        var photos: [EvolutionPhoto] = []
        for p in dto.evolution_photos ?? [] {
            var photoData: Data? = nil
            if let b64 = p.image_base64 {
                photoData = Data(base64Encoded: b64)
            }
            photos.append(
                EvolutionPhoto(
                    id: p.id,
                    patientId: p.patient_id,
                    evaluationId: p.evaluation_id,
                    imagePath: p.image_path,
                    lesionArea: p.lesion_area,
                    notes: p.notes,
                    recordedAt: p.recorded_at,
                    evolutionDiffPercentage: nil,
                    localImageData: photoData
                )
            )
        }
        
        return (eval, photos)
    }
}
