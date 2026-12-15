import Foundation
import UIKit

class DoctorPortalViewModel: ObservableObject {
    // Auth y Seguridad Biométrica
    @Published var isAuthenticated: Bool = false
    @Published var isBiometricUnlocked: Bool = true
    @Published var biometricLockEnabled: Bool {
        didSet {
            UserDefaults.standard.set(biometricLockEnabled, forKey: "melascan_medico_biometric_lock")
        }
    }
    @Published var currentDoctor: DoctorUser?
    @Published var authError: String?
    @Published var authNotice: String?
    @Published var isLoading: Bool = false
    @Published var savedBiometricDoctorName: String? = KeychainHelper.getBiometricUserName()
    @Published var pendingGoogleRegisterEmail: String?
    @Published var pendingGoogleRegisterName: String?
    @Published var pendingApprovalEmail: String?
    @Published var approvalJustGrantedEmail: String?
    
    private let pendingApprovalEmailKey = "melascan_medico_pending_approval_email"
    private var approvalMonitorTask: Task<Void, Never>?
    private var inMemoryPendingPassword: String?
    
    // Navegación principal (pestañas)
    @Published var selectedTab: Int = 0
    
    // 1. Dashboard & Cola
    @Published var appointments: [DoctorAppointment] = []
    @Published var filterByDate: Bool = false
    @Published var selectedDate: Date = Date()
    
    // 2. Consulta Médica Activa
    @Published var activeAppointment: DoctorAppointment?
    @Published var statusBanner: String?
    
    // 3. Historia Clínica de Pacientes
    @Published var patients: [ClinicalPatient] = []
    @Published var selectedPatient: ClinicalPatient?
    @Published var selectedPatientEvaluations: [PatientEvaluationRecord] = []
    @Published var selectedPatientTimeline: [ClinicalTimelineEntry] = []
    @Published var selectedPatientAttachments: [PatientAttachmentRecord] = []
    
    // 4. Agenda, Horarios y Ausencias
    @Published var schedules: [DoctorScheduleRecord] = []
    @Published var absences: [DoctorAbsenceRecord] = []
    
    private let cachedDoctorProfileKey = "melascan_medico_profile_cache_v2"
    
    init() {
        self.biometricLockEnabled = UserDefaults.standard.bool(forKey: "melascan_medico_biometric_lock")
        
        NotificationCenter.default.addObserver(
            forName: NSNotification.Name("DoctorSessionExpired"),
            object: nil,
            queue: .main
        ) { [weak self] _ in
            self?.forceLogout(error: "Tu sesión expiró. Inicia sesión nuevamente.")
        }
        
        // Restaurar sesión únicamente si existe un Bearer Token válido en el Keychain
        if KeychainHelper.getToken() != nil,
           let data = UserDefaults.standard.data(forKey: cachedDoctorProfileKey),
           let doc = try? JSONDecoder().decode(DoctorUser.self, from: data),
           doc.status == "approved" {
            self.currentDoctor = doc
            self.isAuthenticated = true
            self.isBiometricUnlocked = !self.biometricLockEnabled
            Task {
                await refreshFromBackend()
                if self.biometricLockEnabled {
                    await unlockWithBiometrics()
                }
            }
        } else if let pendingEmail = UserDefaults.standard.string(forKey: pendingApprovalEmailKey),
                  !pendingEmail.isEmpty {
            self.pendingApprovalEmail = pendingEmail
            self.authNotice = "Solicitud en revisión administrativa (\(pendingEmail)). Recibirás una notificación en cuanto sea aprobada."
            startMonitoringPendingApproval(for: pendingEmail)
        }
    }
    
    func unlockWithBiometrics() async {
        let ok = await BiometricAuthService.authenticate(reason: "Verifica tu identidad para acceder a historias clínicas")
        await MainActor.run {
            self.isBiometricUnlocked = ok
        }
    }
    
    // MARK: - Estadísticas en Vivo del Dashboard
    
    var filteredAppointments: [DoctorAppointment] {
        if !filterByDate {
            return appointments
        }
        let formatter = DateFormatter()
        formatter.dateFormat = "yyyy-MM-dd"
        let target = formatter.string(from: selectedDate)
        return appointments.filter { $0.dateOnly == target }
    }
    
    var statAttendedCount: Int {
        filteredAppointments.filter { $0.status == "Finalizada" }.count
    }
    
    var statWaitingCount: Int {
        filteredAppointments.filter { $0.status == "EsperandoDoctor" }.count
    }
    
    var statPendingCount: Int {
        filteredAppointments.filter { $0.status == "Pendiente" }.count
    }
    
    var nextCallableAppointment: DoctorAppointment? {
        filteredAppointments.first(where: { ["Pendiente", "EsperandoDoctor"].contains($0.status) })
    }
    
    // MARK: - Autenticación y Registro Especialista (100% Servidor + Keychain)
    
    func login(email: String, password: String) async {
        await MainActor.run {
            isLoading = true
            authError = nil
            authNotice = nil
        }
        
        let trimmedEmail = email.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmedEmail.isEmpty, !password.isEmpty else {
            await MainActor.run {
                authError = "Ingresa tu correo profesional y contraseña."
                isLoading = false
            }
            return
        }
        
        do {
            let data = try await DoctorAPIService.shared.request(
                path: "/api/v1/mobile/doctor/login",
                method: "POST",
                body: ["email": trimmedEmail, "password": password],
                requiresAuth: false
            )
            let decoded = try JSONDecoder().decode(APIDoctorSingleResponse.self, from: data)
            if let token = decoded.token {
                KeychainHelper.saveToken(token)
            }
            let doc = decoded.data
            await completeDoctorSignIn(doc: doc, token: decoded.token)
        } catch {
            let msg = error.localizedDescription
            await MainActor.run {
                self.isLoading = false
                if msg.lowercased().contains("pendiente") {
                    self.authError = nil
                    self.authNotice = msg
                    self.inMemoryPendingPassword = password
                    self.startMonitoringPendingApproval(for: trimmedEmail)
                } else {
                    self.authError = msg
                }
            }
        }
    }
    
    private func completeDoctorSignIn(doc: DoctorUser, token: String?) async {
        stopMonitoringPendingApproval()
        if let token {
            KeychainHelper.saveToken(token)
        }
        if let encoded = try? JSONEncoder().encode(doc) {
            UserDefaults.standard.set(encoded, forKey: cachedDoctorProfileKey)
        }
        await MainActor.run {
            self.selectedPatient = nil
            self.selectedPatientEvaluations = []
            self.selectedPatientTimeline = []
            self.selectedPatientAttachments = []
            self.activeAppointment = nil
            self.appointments = []
            self.patients = []
            self.currentDoctor = doc
            self.isAuthenticated = true
            self.isBiometricUnlocked = true
            self.isLoading = false
        }
        await enrollQuickFaceID(for: doc)
        await refreshFromBackend()
    }
    
    private func enrollQuickFaceID(for doc: DoctorUser) async {
        if let data = try? await DoctorAPIService.shared.request(
            path: "/api/v1/mobile/doctor/auth/biometric-enroll",
            method: "POST",
            body: [:]
        ),
           let decoded = try? JSONDecoder().decode(DoctorBiometricEnrollResp.self, from: data) {
            await MainActor.run {
                KeychainHelper.saveBiometricToken(decoded.biometric_token, userName: doc.name)
                self.savedBiometricDoctorName = doc.name
            }
        }
    }
    
    // MARK: - Continuar con Google (Especialista OAuth 2.0)
    
    func signInWithGoogle() async -> Bool {
        await MainActor.run {
            authError = nil
            authNotice = nil
            pendingGoogleRegisterEmail = nil
            pendingGoogleRegisterName = nil
        }
        
        guard let authURL = URL(string: "\(DoctorAPIService.shared.baseURL)/api/v1/mobile/oauth/google/redirect?role=doctor") else {
            await MainActor.run { authError = "URL de servidor inválida." }
            return false
        }
        
        do {
            let callbackURL = try await DoctorGoogleOAuthManager.shared.startFlow(
                url: authURL,
                callbackScheme: "melascanmedico"
            )
            let items = URLComponents(url: callbackURL, resolvingAgainstBaseURL: false)?.queryItems ?? []
            
            if let err = items.first(where: { $0.name == "error" })?.value {
                await MainActor.run { self.authError = err }
                return false
            }
            if let notice = items.first(where: { $0.name == "notice" })?.value {
                await MainActor.run { self.authNotice = notice }
                return false
            }
            if let regEmail = items.first(where: { $0.name == "register_email" })?.value {
                let regName = items.first(where: { $0.name == "register_name" })?.value ?? ""
                await MainActor.run {
                    self.pendingGoogleRegisterEmail = regEmail
                    self.pendingGoogleRegisterName = regName
                }
                return true // Indica abrir hoja de registro prellenada
            }
            guard let token = items.first(where: { $0.name == "token" })?.value, !token.isEmpty else {
                await MainActor.run { self.authError = "No se recibió el token desde Google." }
                return false
            }
            
            await MainActor.run { isLoading = true }
            KeychainHelper.saveToken(token)
            let meData = try await DoctorAPIService.shared.request(path: "/api/v1/mobile/doctor/me")
            let decoded = try JSONDecoder().decode(APIDoctorSingleResponse.self, from: meData)
            await completeDoctorSignIn(doc: decoded.data, token: token)
            return false
        } catch let error as NSError where error.domain == "GoogleOAuth" && error.code == 1 {
            return false
        } catch {
            await MainActor.run {
                self.authError = error.localizedDescription
                self.isLoading = false
            }
            return false
        }
    }
    
    // MARK: - Entrada Rápida con Face ID (Especialista)
    
    func loginWithQuickFaceID() async {
        guard let bioToken = KeychainHelper.getBiometricToken() else {
            await MainActor.run {
                authError = "Inicia sesión una vez con tu cuenta médica para activar Face ID."
            }
            return
        }
        
        await MainActor.run {
            authError = nil
            authNotice = nil
        }
        
        let ok = await BiometricAuthService.authenticate(reason: "Verifica tu identidad para entrar a Melascan Médico")
        guard ok else { return }
        
        await MainActor.run { isLoading = true }
        do {
            let data = try await DoctorAPIService.shared.request(
                path: "/api/v1/mobile/auth/biometric-login",
                method: "POST",
                body: ["biometric_token": bioToken, "role": "doctor"],
                requiresAuth: false
            )
            let decoded = try JSONDecoder().decode(APIDoctorSingleResponse.self, from: data)
            await completeDoctorSignIn(doc: decoded.data, token: decoded.token)
        } catch {
            await MainActor.run {
                KeychainHelper.deleteBiometricToken()
                self.savedBiometricDoctorName = nil
                self.authError = error.localizedDescription
                self.isLoading = false
            }
        }
    }
    
    // MARK: - Código Rápido de 6 dígitos (OTP) y Recuperación de Contraseña (Especialista)
    
    func sendOtpCode(email: String) async -> (ok: Bool, devCode: String?, message: String) {
        let trimmed = email.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmed.isEmpty else {
            return (false, nil, "Ingresa tu correo profesional.")
        }
        do {
            let data = try await DoctorAPIService.shared.request(
                path: "/api/v1/mobile/auth/otp/send",
                method: "POST",
                body: ["email": trimmed, "role": "doctor"],
                requiresAuth: false
            )
            let decoded = try JSONDecoder().decode(DoctorAuthCodeResp.self, from: data)
            return (true, decoded.dev_code, decoded.message)
        } catch {
            return (false, nil, error.localizedDescription)
        }
    }
    
    func verifyOtpCode(email: String, code: String) async -> (ok: Bool, error: String?) {
        let tEmail = email.trimmingCharacters(in: .whitespacesAndNewlines)
        let tCode = code.trimmingCharacters(in: .whitespacesAndNewlines)
        guard tCode.count == 6 else {
            return (false, "Ingresa los 6 dígitos del código.")
        }
        do {
            let data = try await DoctorAPIService.shared.request(
                path: "/api/v1/mobile/auth/otp/verify",
                method: "POST",
                body: ["email": tEmail, "code": tCode, "role": "doctor"],
                requiresAuth: false
            )
            let decoded = try JSONDecoder().decode(APIDoctorSingleResponse.self, from: data)
            await completeDoctorSignIn(doc: decoded.data, token: decoded.token)
            return (true, nil)
        } catch {
            return (false, error.localizedDescription)
        }
    }
    
    func sendPasswordReset(email: String) async -> (ok: Bool, devCode: String?, message: String) {
        let trimmed = email.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmed.isEmpty else {
            return (false, nil, "Ingresa tu correo profesional.")
        }
        do {
            let data = try await DoctorAPIService.shared.request(
                path: "/api/v1/mobile/auth/password/send-code",
                method: "POST",
                body: ["email": trimmed, "role": "doctor"],
                requiresAuth: false
            )
            let decoded = try JSONDecoder().decode(DoctorAuthCodeResp.self, from: data)
            return (true, decoded.dev_code, decoded.message)
        } catch {
            return (false, nil, error.localizedDescription)
        }
    }
    
    func confirmPasswordReset(email: String, code: String, newPassword: String, confirmPassword: String) async -> (ok: Bool, message: String) {
        guard newPassword.count >= 8 else {
            return (false, "La contraseña profesional debe tener al menos 8 caracteres.")
        }
        guard newPassword == confirmPassword else {
            return (false, "Las contraseñas no coinciden.")
        }
        do {
            let data = try await DoctorAPIService.shared.request(
                path: "/api/v1/mobile/auth/password/reset",
                method: "POST",
                body: [
                    "email": email.trimmingCharacters(in: .whitespacesAndNewlines),
                    "code": code.trimmingCharacters(in: .whitespacesAndNewlines),
                    "password": newPassword,
                    "role": "doctor"
                ],
                requiresAuth: false
            )
            let decoded = try JSONDecoder().decode(DoctorAuthCodeResp.self, from: data)
            await MainActor.run {
                self.authNotice = decoded.message
            }
            return (true, decoded.message)
        } catch {
            return (false, error.localizedDescription)
        }
    }
    
    func registerSpecialist(
        name: String,
        email: String,
        licenseNumber: String,
        specialty: String,
        phone: String,
        password: String,
        confirmPassword: String
    ) async -> Bool {
        await MainActor.run {
            isLoading = true
            authError = nil
            authNotice = nil
        }
        
        let tName = name.trimmingCharacters(in: .whitespacesAndNewlines)
        let tEmail = email.trimmingCharacters(in: .whitespacesAndNewlines)
        let tLicense = licenseNumber.trimmingCharacters(in: .whitespacesAndNewlines)
        let tSpecialty = specialty.trimmingCharacters(in: .whitespacesAndNewlines)
        
        guard !tName.isEmpty, !tEmail.isEmpty, !tLicense.isEmpty, !tSpecialty.isEmpty else {
            await MainActor.run {
                authError = "Completa todos los campos profesionales obligatorios."
                isLoading = false
            }
            return false
        }
        
        guard password.count >= 8 else {
            await MainActor.run {
                authError = "La contraseña debe tener mínimo 8 caracteres."
                isLoading = false
            }
            return false
        }
        
        guard password == confirmPassword else {
            await MainActor.run {
                authError = "Las contraseñas no coinciden."
                isLoading = false
            }
            return false
        }
        
        do {
            _ = try await DoctorAPIService.shared.request(
                path: "/api/v1/mobile/doctor/register",
                method: "POST",
                body: [
                    "name": tName,
                    "email": tEmail,
                    "medical_license_number": tLicense,
                    "professional_specialty": tSpecialty,
                    "professional_phone": phone,
                    "password": password
                ],
                requiresAuth: false
            )
            await MainActor.run {
                self.isLoading = false
                self.approvalJustGrantedEmail = nil
                self.inMemoryPendingPassword = password
                self.authNotice = "Solicitud enviada al Administrador. Te avisaremos con una notificación y correo apenas autoricen tu cuenta."
                self.startMonitoringPendingApproval(for: tEmail)
            }
            return true
        } catch {
            await MainActor.run {
                self.authError = error.localizedDescription
                self.isLoading = false
            }
            return false
        }
    }
    
    func logout() {
        Task {
            _ = try? await DoctorAPIService.shared.request(path: "/api/v1/mobile/doctor/logout", method: "POST", body: [:])
            await MainActor.run {
                self.forceLogout(error: nil)
            }
        }
    }
    
    // MARK: - Monitoreo en Vivo de Aprobación Administrativa + Banner Nativo iOS
    
    func startMonitoringPendingApproval(for email: String) {
        let normalized = email.trimmingCharacters(in: .whitespacesAndNewlines).lowercased()
        guard !normalized.isEmpty else { return }
        
        UserDefaults.standard.set(normalized, forKey: pendingApprovalEmailKey)
        pendingApprovalEmail = normalized
        approvalMonitorTask?.cancel()
        
        approvalMonitorTask = Task { [weak self] in
            await DoctorNotificationManager.shared.requestAuthorization()
            
            while !Task.isCancelled {
                try? await Task.sleep(nanoseconds: 4_000_000_000) // Revisión ligera cada 4 segundos
                guard let self, !Task.isCancelled, !self.isAuthenticated else { break }
                
                guard let encodedEmail = normalized.addingPercentEncoding(withAllowedCharacters: .urlQueryAllowed),
                      let data = try? await DoctorAPIService.shared.request(
                          path: "/api/v1/mobile/doctor/application-status?email=\(encodedEmail)",
                          method: "GET",
                          requiresAuth: false
                      ),
                      let resp = try? JSONDecoder().decode(DoctorApplicationStatusResp.self, from: data) else {
                    continue
                }
                
                if resp.status == "approved" {
                    await MainActor.run {
                        self.stopMonitoringPendingApproval()
                        self.approvalJustGrantedEmail = resp.email ?? normalized
                        self.authError = nil
                        self.authNotice = "¡Tu solicitud fue aprobada por el Administrador! Ya puedes ingresar al portal médico."
                        DoctorNotificationManager.shared.triggerDecisionBanner(
                            approved: true,
                            doctorName: resp.name ?? "Especialista"
                        )
                    }
                    break
                } else if resp.status == "rejected" {
                    await MainActor.run {
                        self.stopMonitoringPendingApproval()
                        self.authNotice = nil
                        self.authError = "Tu solicitud de acceso profesional fue rechazada por Administración."
                        DoctorNotificationManager.shared.triggerDecisionBanner(
                            approved: false,
                            doctorName: resp.name ?? "Especialista"
                        )
                    }
                    break
                }
            }
        }
    }
    
    func stopMonitoringPendingApproval() {
        approvalMonitorTask?.cancel()
        approvalMonitorTask = nil
        pendingApprovalEmail = nil
        UserDefaults.standard.removeObject(forKey: pendingApprovalEmailKey)
    }
    
    var canAutoEnterAfterApproval: Bool {
        approvalJustGrantedEmail != nil && (inMemoryPendingPassword?.isEmpty == false)
    }
    
    func enterImmediatelyAfterApproval() async {
        guard let email = approvalJustGrantedEmail,
              let pwd = inMemoryPendingPassword, !pwd.isEmpty else { return }
        await login(email: email, password: pwd)
    }
    
    private func forceLogout(error: String?) {
        KeychainHelper.deleteToken()
        UserDefaults.standard.removeObject(forKey: cachedDoctorProfileKey)
        isAuthenticated = false
        currentDoctor = nil
        activeAppointment = nil
        appointments = []
        patients = []
        selectedPatient = nil
        selectedPatientEvaluations = []
        selectedPatientTimeline = []
        selectedPatientAttachments = []
        selectedTab = 0
        authError = error
        savedBiometricDoctorName = KeychainHelper.getBiometricUserName()
    }
    
    // MARK: - Sincronización desde Backend Laravel
    
    func refreshFromBackend() async {
        do {
            async let dashTask = DoctorAPIService.shared.request(path: "/api/v1/mobile/doctor/dashboard")
            async let patTask = DoctorAPIService.shared.request(path: "/api/v1/mobile/doctor/patients")
            async let schedTask = DoctorAPIService.shared.request(path: "/api/v1/mobile/doctor/schedules")
            
            let (dashData, patData, schedData) = try await (dashTask, patTask, schedTask)
            let dashDecoded = try JSONDecoder().decode(APIDashboardResponse.self, from: dashData)
            let patDecoded = try JSONDecoder().decode(APIPatientsListResp.self, from: patData)
            let schedDecoded = try JSONDecoder().decode(APISchedulesResp.self, from: schedData)
            
            await MainActor.run {
                self.appointments = dashDecoded.data.appointments
                self.patients = patDecoded.data
                self.schedules = schedDecoded.data.schedules
                self.absences = schedDecoded.data.absences
                
                if self.patients.isEmpty {
                    self.selectedPatient = nil
                    self.selectedPatientEvaluations = []
                    self.selectedPatientTimeline = []
                    self.selectedPatientAttachments = []
                } else if let currentSel = self.selectedPatient,
                          self.patients.contains(where: { $0.id == currentSel.id }) {
                    // Mantener paciente seleccionado si pertenece a este médico
                } else if let first = self.patients.first {
                    self.loadPatientHistory(patient: first)
                }
            }
        } catch {
            await MainActor.run {
                self.statusBanner = error.localizedDescription
            }
        }
    }
    
    // MARK: - Acciones de Cola y Consulta Médica
    
    func callNextPatient() {
        if let next = nextCallableAppointment {
            callPatient(appointmentId: next.id)
        } else if let inConsult = filteredAppointments.first(where: { $0.status == "EnConsulta" }) {
            openConsultation(appointment: inConsult)
        } else {
            statusBanner = "No hay pacientes pendientes o en espera para llamar."
        }
    }
    
    func callPatient(appointmentId: Int) {
        Task {
            do {
                let data = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/appointments/\(appointmentId)/call",
                    method: "POST",
                    body: [:]
                )
                let decoded = try JSONDecoder().decode(APIAppointmentResp.self, from: data)
                await MainActor.run {
                    if let idx = self.appointments.firstIndex(where: { $0.id == appointmentId }) {
                        self.appointments[idx] = decoded.data
                    }
                    self.activeAppointment = decoded.data
                    self.selectedTab = 1
                    self.statusBanner = "Paciente \(decoded.data.patientName) llamado a consulta."
                }
            } catch {
                await MainActor.run {
                    self.statusBanner = error.localizedDescription
                }
            }
        }
    }
    
    func openConsultation(appointment: DoctorAppointment) {
        self.activeAppointment = appointment
        self.selectedTab = 1
    }
    
    func saveTriageVitals(appointmentId: Int, vitals: TriageVitals) {
        Task {
            do {
                let data = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/appointments/\(appointmentId)/triage",
                    method: "PUT",
                    body: [
                        "temperatura_c": vitals.temperaturaC as Any,
                        "frecuencia_cardiaca": vitals.frecuenciaCardiaca as Any,
                        "frecuencia_respiratoria": vitals.frecuenciaRespiratoria as Any,
                        "peso_kg": vitals.pesoKg as Any,
                        "altura_cm": vitals.alturaCm as Any,
                        "dolor_escala": vitals.dolorEscala as Any
                    ]
                )
                let decoded = try JSONDecoder().decode(APIAppointmentResp.self, from: data)
                await MainActor.run {
                    if let idx = self.appointments.firstIndex(where: { $0.id == appointmentId }) {
                        self.appointments[idx] = decoded.data
                    }
                    self.activeAppointment = decoded.data
                    self.statusBanner = "Signos vitales de triaje corregidos y guardados."
                }
            } catch {
                await MainActor.run {
                    self.statusBanner = error.localizedDescription
                }
            }
        }
    }
    
    func saveConsultation(appointmentId: Int, data: ConsultationData, finalize: Bool) {
        Task {
            do {
                let respData = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/appointments/\(appointmentId)/consultation",
                    method: "PUT",
                    body: [
                        "motivo": data.motivo,
                        "historia_enfermedad": data.historiaEnfermedad,
                        "evaluacion": data.evaluacion,
                        "diagnostico_cie10": data.diagnosticoCie10,
                        "diagnostico_texto": data.diagnosticoTexto,
                        "diagnostico_secundario_cie10": data.diagnosticoSecundarioCie10,
                        "diagnostico_secundario_texto": data.diagnosticoSecundarioTexto,
                        "plan": data.plan,
                        "treatment_name": data.treatmentName,
                        "treatment_instructions": data.treatmentInstructions,
                        "follow_up_on": data.followUpOn.isEmpty ? NSNull() : data.followUpOn,
                        "routine_am": data.routineAm,
                        "routine_pm": data.routinePm,
                        "finalize": finalize
                    ]
                )
                let decoded = try JSONDecoder().decode(APIAppointmentResp.self, from: respData)
                await MainActor.run {
                    if let idx = self.appointments.firstIndex(where: { $0.id == appointmentId }) {
                        self.appointments[idx] = decoded.data
                    }
                    if finalize {
                        self.activeAppointment = nil
                        self.selectedTab = 0
                        self.statusBanner = "Consulta finalizada y registrada en la historia clínica."
                    } else {
                        self.activeAppointment = decoded.data
                        self.statusBanner = "Anamnesis y diagnóstico guardados."
                    }
                }
            } catch {
                await MainActor.run {
                    self.statusBanner = error.localizedDescription
                }
            }
        }
    }
    
    func addPrescription(appointmentId: Int, medicamento: String, concentracion: String, dosis: String, via: String, frecuencia: String, duracion: String) {
        Task {
            do {
                let data = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/appointments/\(appointmentId)/prescriptions",
                    method: "POST",
                    body: [
                        "medicamento": medicamento,
                        "concentracion": concentracion,
                        "dosis": dosis,
                        "via": via,
                        "frecuencia": frecuencia,
                        "duracion": duracion
                    ]
                )
                let decoded = try JSONDecoder().decode(APIAppointmentResp.self, from: data)
                await MainActor.run {
                    if let idx = self.appointments.firstIndex(where: { $0.id == appointmentId }) {
                        self.appointments[idx] = decoded.data
                    }
                    self.activeAppointment = decoded.data
                    self.statusBanner = "Receta médica emitida (\(medicamento))."
                }
            } catch {
                await MainActor.run { self.statusBanner = error.localizedDescription }
            }
        }
    }
    
    func addLabOrder(appointmentId: Int, tipo: String, nombre: String, indicacion: String) {
        Task {
            do {
                let data = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/appointments/\(appointmentId)/orders",
                    method: "POST",
                    body: [
                        "tipo": tipo,
                        "nombre": nombre,
                        "indicacion_clinica": indicacion
                    ]
                )
                let decoded = try JSONDecoder().decode(APIAppointmentResp.self, from: data)
                await MainActor.run {
                    if let idx = self.appointments.firstIndex(where: { $0.id == appointmentId }) {
                        self.appointments[idx] = decoded.data
                    }
                    self.activeAppointment = decoded.data
                    self.statusBanner = "Orden de \(tipo.lowercased()) emitida (\(nombre))."
                }
            } catch {
                await MainActor.run { self.statusBanner = error.localizedDescription }
            }
        }
    }
    
    func addCertificate(appointmentId: Int, tipo: String, desde: String, dias: Int, observaciones: String) {
        Task {
            do {
                let data = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/appointments/\(appointmentId)/certificate",
                    method: "POST",
                    body: [
                        "tipo": tipo,
                        "desde": desde,
                        "dias_autorizados": dias,
                        "observaciones": observaciones
                    ]
                )
                let decoded = try JSONDecoder().decode(APIAppointmentResp.self, from: data)
                await MainActor.run {
                    if let idx = self.appointments.firstIndex(where: { $0.id == appointmentId }) {
                        self.appointments[idx] = decoded.data
                    }
                    self.activeAppointment = decoded.data
                    self.statusBanner = "Certificado médico emitido."
                }
            } catch {
                await MainActor.run { self.statusBanner = error.localizedDescription }
            }
        }
    }
    
    // MARK: - 3. Historia Clínica del Paciente + Adjuntos Reales
    
    func openPatientHistoryFromQueue(patientId: Int) {
        if let found = patients.first(where: { $0.id == patientId }) {
            loadPatientHistory(patient: found)
        }
        selectedTab = 2
    }
    
    func loadPatientHistory(patient: ClinicalPatient) {
        self.selectedPatient = patient
        Task {
            do {
                let data = try await DoctorAPIService.shared.request(path: "/api/v1/mobile/doctor/patients/\(patient.id)/history")
                let decoded = try JSONDecoder().decode(APIPatientHistoryResp.self, from: data)
                await MainActor.run {
                    self.selectedPatientEvaluations = decoded.data.evaluations
                    self.selectedPatientTimeline = decoded.data.timeline
                    self.selectedPatientAttachments = decoded.data.attachments ?? []
                }
            } catch {
                await MainActor.run {
                    self.statusBanner = error.localizedDescription
                }
            }
        }
    }
    
    func uploadRealAttachment(category: String, fileName: String, fileData: Data, mimeType: String) {
        guard let pat = selectedPatient else { return }
        Task {
            do {
                let data = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/patients/\(pat.id)/attachments",
                    method: "POST",
                    body: [
                        "category": category,
                        "file_name": fileName,
                        "file_base64": fileData.base64EncodedString(),
                        "mime_type": mimeType
                    ]
                )
                let decoded = try JSONDecoder().decode(APIAttachmentSingleResp.self, from: data)
                await MainActor.run {
                    self.selectedPatientAttachments.insert(decoded.data, at: 0)
                    self.statusBanner = "Archivo clínico \(fileName) subido de forma privada."
                }
            } catch {
                await MainActor.run {
                    self.statusBanner = error.localizedDescription
                }
            }
        }
    }
    
    // MARK: - 4. Agenda, Horarios y Ausencias
    
    func addSchedules(specialty: String, weekdays: [Int], startTime: String, endTime: String, durationMinutes: Int, site: String, validFrom: String, validUntil: String?) {
        Task {
            do {
                _ = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/schedules",
                    method: "POST",
                    body: [
                        "specialty": specialty,
                        "weekdays": weekdays,
                        "start_time": startTime,
                        "end_time": endTime,
                        "duration_minutes": durationMinutes,
                        "valid_from": validFrom,
                        "valid_until": validUntil as Any,
                        "site": site
                    ]
                )
                await refreshFromBackend()
                await MainActor.run {
                    self.statusBanner = "Horario de atención guardado."
                }
            } catch {
                await MainActor.run { self.statusBanner = error.localizedDescription }
            }
        }
    }
    
    func removeSchedule(id: Int) {
        Task {
            do {
                _ = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/schedules/\(id)",
                    method: "DELETE"
                )
                await MainActor.run {
                    self.schedules.removeAll { $0.id == id }
                }
            } catch {
                await MainActor.run { self.statusBanner = error.localizedDescription }
            }
        }
    }
    
    func addAbsence(startsOn: String, endsOn: String, reason: String) {
        Task {
            do {
                _ = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/absences",
                    method: "POST",
                    body: [
                        "starts_on": startsOn,
                        "ends_on": endsOn,
                        "reason": reason
                    ]
                )
                await refreshFromBackend()
                await MainActor.run {
                    self.statusBanner = "Ausencia registrada; esos días no ofrecerán horarios."
                }
            } catch {
                await MainActor.run { self.statusBanner = error.localizedDescription }
            }
        }
    }
    
    // MARK: - 6. Perfil Profesional del Médico
    
    func updateProfessionalProfile(
        name: String,
        specialty: String,
        license: String,
        phone: String,
        city: String,
        modality: String,
        address: String,
        latitude: Double?,
        longitude: Double?,
        signatureData: Data?
    ) {
        Task {
            do {
                let data = try await DoctorAPIService.shared.request(
                    path: "/api/v1/mobile/doctor/profile",
                    method: "POST",
                    body: [
                        "name": name,
                        "professional_specialty": specialty,
                        "medical_license_number": license,
                        "professional_phone": phone,
                        "clinic_city": city,
                        "consultation_mode": modality,
                        "clinic_address": address,
                        "clinic_latitude": latitude as Any,
                        "clinic_longitude": longitude as Any
                    ]
                )
                let decoded = try JSONDecoder().decode(APIDoctorSingleResponse.self, from: data)
                if let encoded = try? JSONEncoder().encode(decoded.data) {
                    UserDefaults.standard.set(encoded, forKey: cachedDoctorProfileKey)
                }
                await MainActor.run {
                    self.currentDoctor = decoded.data
                    self.statusBanner = "Perfil profesional actualizado correctamente."
                }
            } catch {
                await MainActor.run { self.statusBanner = error.localizedDescription }
            }
        }
    }
}
