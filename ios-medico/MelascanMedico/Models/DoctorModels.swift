import Foundation
import UIKit

struct DoctorUser: Identifiable, Codable {
    var id: Int
    var name: String
    var email: String
    var role: String = "doctor"
    var status: String = "approved" // approved, pending, rejected
    var medicalLicenseNumber: String
    var professionalSpecialty: String
    var professionalPhone: String?
    var clinicCity: String?
    var clinicAddress: String?
    var consultationMode: String = "presencial" // presencial, virtual, ambas
    var clinicLatitude: Double?
    var clinicLongitude: Double?
    var signatureImageData: Data?
    
    enum CodingKeys: String, CodingKey {
        case id, name, email, role, status
        case medicalLicenseNumber = "medical_license_number"
        case professionalSpecialty = "professional_specialty"
        case professionalPhone = "professional_phone"
        case clinicCity = "clinic_city"
        case clinicAddress = "clinic_address"
        case consultationMode = "consultation_mode"
        case clinicLatitude = "clinic_latitude"
        case clinicLongitude = "clinic_longitude"
        case signatureImageData
    }
}

extension DoctorUser {
    init(from decoder: Decoder) throws {
        let c = try decoder.container(keyedBy: CodingKeys.self)
        id = try c.decode(Int.self, forKey: .id)
        name = try c.decodeIfPresent(String.self, forKey: .name) ?? "Especialista"
        email = try c.decodeIfPresent(String.self, forKey: .email) ?? ""
        role = try c.decodeIfPresent(String.self, forKey: .role) ?? "doctor"
        status = try c.decodeIfPresent(String.self, forKey: .status) ?? "approved"
        medicalLicenseNumber = try c.decodeIfPresent(String.self, forKey: .medicalLicenseNumber) ?? "CMP"
        professionalSpecialty = try c.decodeIfPresent(String.self, forKey: .professionalSpecialty) ?? "Dermatología"
        professionalPhone = try c.decodeIfPresent(String.self, forKey: .professionalPhone)
        clinicCity = try c.decodeIfPresent(String.self, forKey: .clinicCity)
        clinicAddress = try c.decodeIfPresent(String.self, forKey: .clinicAddress)
        consultationMode = try c.decodeIfPresent(String.self, forKey: .consultationMode) ?? "presencial"
        clinicLatitude = try c.decodeIfPresent(Double.self, forKey: .clinicLatitude)
        clinicLongitude = try c.decodeIfPresent(Double.self, forKey: .clinicLongitude)
        signatureImageData = try c.decodeIfPresent(Data.self, forKey: .signatureImageData)
    }
}

struct TriageVitals: Codable {
    var pesoKg: Double?
    var alturaCm: Double?
    var temperaturaC: Double?
    var frecuenciaCardiaca: Int?
    var frecuenciaRespiratoria: Int?
    var dolorEscala: Int?
    var presionSistolica: Int?
    var presionDiastolica: Int?
    var saturacionOxigeno: Double?
    var notas: String?
    
    enum CodingKeys: String, CodingKey {
        case pesoKg = "peso_kg"
        case alturaCm = "altura_cm"
        case temperaturaC = "temperatura_c"
        case frecuenciaCardiaca = "frecuencia_cardiaca"
        case frecuenciaRespiratoria = "frecuencia_respiratoria"
        case dolorEscala = "dolor_escala"
        case presionSistolica = "presion_sistolica"
        case presionDiastolica = "presion_diastolica"
        case saturacionOxigeno = "saturacion_oxigeno"
        case notas
    }
}

struct ConsultationData: Codable {
    var id: Int?
    var motivo: String = ""
    var historiaEnfermedad: String = ""
    var evaluacion: String = ""
    var diagnosticoCie10: String = ""
    var diagnosticoTexto: String = ""
    var diagnosticoSecundarioCie10: String = ""
    var diagnosticoSecundarioTexto: String = ""
    var plan: String = ""
    var treatmentName: String = ""
    var treatmentInstructions: String = ""
    var treatmentStartsOn: String = ""
    var treatmentEndsOn: String = ""
    var followUpOn: String = ""
    var routineAm: Bool = false
    var routinePm: Bool = false
    
    enum CodingKeys: String, CodingKey {
        case id, motivo, evaluacion, plan
        case historiaEnfermedad = "historia_enfermedad"
        case diagnosticoCie10 = "diagnostico_cie10"
        case diagnosticoTexto = "diagnostico_texto"
        case diagnosticoSecundarioCie10 = "diagnostico_secundario_cie10"
        case diagnosticoSecundarioTexto = "diagnostico_secundario_texto"
        case treatmentName = "treatment_name"
        case treatmentInstructions = "treatment_instructions"
        case treatmentStartsOn = "treatment_starts_on"
        case treatmentEndsOn = "treatment_ends_on"
        case followUpOn = "follow_up_on"
        case routineAm = "routine_am"
        case routinePm = "routine_pm"
    }
}

extension ConsultationData {
    init(from decoder: Decoder) throws {
        let c = try decoder.container(keyedBy: CodingKeys.self)
        id = try c.decodeIfPresent(Int.self, forKey: .id)
        motivo = try c.decodeIfPresent(String.self, forKey: .motivo) ?? ""
        historiaEnfermedad = try c.decodeIfPresent(String.self, forKey: .historiaEnfermedad) ?? ""
        evaluacion = try c.decodeIfPresent(String.self, forKey: .evaluacion) ?? ""
        diagnosticoCie10 = try c.decodeIfPresent(String.self, forKey: .diagnosticoCie10) ?? ""
        diagnosticoTexto = try c.decodeIfPresent(String.self, forKey: .diagnosticoTexto) ?? ""
        diagnosticoSecundarioCie10 = try c.decodeIfPresent(String.self, forKey: .diagnosticoSecundarioCie10) ?? ""
        diagnosticoSecundarioTexto = try c.decodeIfPresent(String.self, forKey: .diagnosticoSecundarioTexto) ?? ""
        plan = try c.decodeIfPresent(String.self, forKey: .plan) ?? ""
        treatmentName = try c.decodeIfPresent(String.self, forKey: .treatmentName) ?? ""
        treatmentInstructions = try c.decodeIfPresent(String.self, forKey: .treatmentInstructions) ?? ""
        treatmentStartsOn = try c.decodeIfPresent(String.self, forKey: .treatmentStartsOn) ?? ""
        treatmentEndsOn = try c.decodeIfPresent(String.self, forKey: .treatmentEndsOn) ?? ""
        followUpOn = try c.decodeIfPresent(String.self, forKey: .followUpOn) ?? ""
        routineAm = try c.decodeIfPresent(Bool.self, forKey: .routineAm) ?? false
        routinePm = try c.decodeIfPresent(Bool.self, forKey: .routinePm) ?? false
    }
}

struct PrescriptionRecord: Identifiable, Codable {
    var id: Int
    var medicamento: String
    var concentracion: String?
    var dosis: String
    var via: String?
    var frecuencia: String
    var duracion: String
}

struct LabOrderRecord: Identifiable, Codable {
    var id: Int
    var tipo: String // Laboratorio, Imagen
    var indicacionClinica: String?
    var items: [String]
    
    enum CodingKeys: String, CodingKey {
        case id, tipo, items
        case indicacionClinica = "indicacion_clinica"
    }
}

struct CertificateRecord: Identifiable, Codable {
    var id: Int
    var tipo: String
    var numero: String
    var desde: String?
    var hasta: String?
    var diasAutorizados: Int?
    var observaciones: String?
    
    enum CodingKeys: String, CodingKey {
        case id, tipo, numero, desde, hasta, observaciones
        case diasAutorizados = "dias_autorizados"
    }
}

struct DoctorAppointment: Identifiable, Codable {
    var id: Int
    var patientId: Int
    var patientUserId: Int?
    var patientName: String
    var patientDocument: String
    var doctorId: Int
    var specialty: String
    var startsAt: String
    var timeOnly: String
    var dateOnly: String
    var status: String // Pendiente, EnTriaje, EsperandoDoctor, EnConsulta, Finalizada, Cancelada
    var reason: String?
    var triage: TriageVitals?
    var consultation: ConsultationData?
    var prescriptions: [PrescriptionRecord]?
    var orders: [LabOrderRecord]?
    var certificate: CertificateRecord?
    
    enum CodingKeys: String, CodingKey {
        case id
        case patientId = "patient_id"
        case patientUserId = "patient_user_id"
        case patientName = "patient_name"
        case patientDocument = "patient_document"
        case doctorId = "doctor_id"
        case specialty
        case startsAt = "starts_at"
        case timeOnly = "time_only"
        case dateOnly = "date_only"
        case status, reason, triage, consultation, prescriptions, orders, certificate
    }
}

struct ClinicalPatient: Identifiable, Codable {
    var id: Int
    var userId: Int?
    var displayName: String
    var document: String
    var birthDate: String?
    var phone: String?
    var email: String?
    var allergies: String?
    var background: String?
    
    enum CodingKeys: String, CodingKey {
        case id
        case userId = "user_id"
        case displayName = "display_name"
        case document
        case birthDate = "birth_date"
        case phone, email, allergies, background
    }
}

struct PatientEvolutionPhotoRecord: Identifiable, Codable {
    var id: Int
    var takenAt: String
    var caption: String?
    var imageBase64: String?
    
    var uiImage: UIImage? {
        guard let b64 = imageBase64, let data = Data(base64Encoded: b64) else { return nil }
        return UIImage(data: data)
    }
    
    enum CodingKeys: String, CodingKey {
        case id
        case takenAt = "taken_at"
        case caption
        case imageBase64 = "image_base64"
    }
}

struct PatientEvaluationRecord: Identifiable, Codable {
    var id: Int
    var date: String
    var location: String
    var score: Double
    var riskLevel: String
    var asymmetry: Int
    var irregularBorders: Int
    var multipleColors: Int
    var diameter: Int
    var evolution: Int
    var warningSymptoms: Int
    var familyHistory: Int
    var aiStatus: String
    var imageBase64: String?
    var evolutionPhotos: [PatientEvolutionPhotoRecord]
    
    var uiImage: UIImage? {
        guard let b64 = imageBase64, let data = Data(base64Encoded: b64) else { return nil }
        return UIImage(data: data)
    }
    
    enum CodingKeys: String, CodingKey {
        case id, date, location, score
        case riskLevel = "risk_level"
        case asymmetry
        case irregularBorders = "irregular_borders"
        case multipleColors = "multiple_colors"
        case diameter, evolution
        case warningSymptoms = "warning_symptoms"
        case familyHistory = "family_history"
        case aiStatus = "ai_status"
        case imageBase64 = "image_base64"
        case evolutionPhotos = "evolution_photos"
    }
}

struct ClinicalTimelineEntry: Identifiable, Codable {
    var id: Int
    var date: String
    var doctor: String
    var specialty: String
    var diagnosisCode: String?
    var diagnosis: String
    var secondaryDiagnosisCode: String?
    var secondaryDiagnosis: String?
    var evaluation: String
    var plan: String?
    var treatmentName: String?
    var treatmentInstructions: String?
    var followUpOn: String?
    var prescriptions: [PrescriptionRecord]
    var orders: [LabOrderRecord]
    var certificate: CertificateRecord?
    
    enum CodingKeys: String, CodingKey {
        case id, date, doctor, specialty
        case diagnosisCode = "diagnosis_code"
        case diagnosis
        case secondaryDiagnosisCode = "secondary_diagnosis_code"
        case secondaryDiagnosis = "secondary_diagnosis"
        case evaluation, plan
        case treatmentName = "treatment_name"
        case treatmentInstructions = "treatment_instructions"
        case followUpOn = "follow_up_on"
        case prescriptions, orders, certificate
    }
}

struct PatientAttachmentRecord: Identifiable, Codable {
    var id: Int
    var patientId: Int
    var category: String // Laboratorio, Imagen, Otro
    var fileName: String
    var uploadedAt: String
}

struct DoctorScheduleRecord: Identifiable, Codable {
    var id: Int
    var medicoId: Int
    var especialidad: String
    var diaSemana: Int // 1 = Lunes ... 7 = Domingo
    var horaInicio: String
    var horaFin: String
    var duracionMinutos: Int
    var vigenteDesde: String
    var vigenteHasta: String?
    var sede: String?
    var activo: Bool
    
    var weekdayName: String {
        switch diaSemana {
        case 1: return "Lunes"
        case 2: return "Martes"
        case 3: return "Miércoles"
        case 4: return "Jueves"
        case 5: return "Viernes"
        case 6: return "Sábado"
        case 7: return "Domingo"
        default: return "Día \(diaSemana)"
        }
    }
    
    enum CodingKeys: String, CodingKey {
        case id
        case medicoId = "medico_id"
        case especialidad
        case diaSemana = "dia_semana"
        case horaInicio = "hora_inicio"
        case horaFin = "hora_fin"
        case duracionMinutos = "duracion_minutos"
        case vigenteDesde = "vigente_desde"
        case vigenteHasta = "vigente_hasta"
        case sede, activo
    }
}

struct DoctorAbsenceRecord: Identifiable, Codable {
    var id: Int
    var doctorId: Int
    var startsOn: String
    var endsOn: String
    var reason: String?
    
    enum CodingKeys: String, CodingKey {
        case id
        case doctorId = "doctor_id"
        case startsOn = "starts_on"
        case endsOn = "ends_on"
        case reason
    }
}

// Catálogo CIE-10 dermatológico oficial de specialist-portal.js
struct CIE10Item: Identifiable {
    let code: String
    let name: String
    var id: String { code }
}

enum CIE10Catalog {
    static let suggestions: [CIE10Item] = [
        CIE10Item(code: "C43.9", name: "Melanoma maligno de piel"),
        CIE10Item(code: "C44.91", name: "Carcinoma basocelular de piel"),
        CIE10Item(code: "L57.0", name: "Queratosis actínica"),
        CIE10Item(code: "L82.1", name: "Queratosis seborreica benigna"),
        CIE10Item(code: "D22.9", name: "Nevus melanocítico común"),
        CIE10Item(code: "D23.9", name: "Dermatofibroma / tumor benigno de piel"),
        CIE10Item(code: "D18.00", name: "Lesión vascular (hemangioma)"),
        CIE10Item(code: "L70.9", name: "Acné"),
        CIE10Item(code: "L30.9", name: "Eczema / dermatitis"),
        CIE10Item(code: "L40.9", name: "Psoriasis")
    ]
}
