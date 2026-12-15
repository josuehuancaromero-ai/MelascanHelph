import Foundation

struct AdminUser: Identifiable, Codable {
    let id: Int
    let name: String
    let email: String
    let role: String
}

struct DoctorRequestItem: Identifiable, Codable, Equatable {
    let id: Int
    var name: String
    var email: String
    var status: String // pending, approved, rejected
    var professionalSpecialty: String
    var medicalLicenseNumber: String
    var professionalPhone: String?
    var clinicCity: String?
    var consultationMode: String?
    var requestedAt: String
    
    enum CodingKeys: String, CodingKey {
        case id, name, email, status
        case professionalSpecialty = "professional_specialty"
        case medicalLicenseNumber = "medical_license_number"
        case professionalPhone = "professional_phone"
        case clinicCity = "clinic_city"
        case consultationMode = "consultation_mode"
        case requestedAt = "requested_at"
    }
}

struct AdminPatientSummary: Identifiable, Codable {
    let id: Int
    let name: String
    let email: String
    let city: String
    let skinTone: String
    let registeredAt: String
    
    enum CodingKeys: String, CodingKey {
        case id, name, email, city
        case skinTone = "skin_tone"
        case registeredAt = "registered_at"
    }
}

struct AdminSystemStats: Codable {
    var pendingDoctors: Int
    var approvedDoctors: Int
    var rejectedDoctors: Int
    var totalPatients: Int
    var totalEvaluations: Int
    var totalAppointments: Int
    
    enum CodingKeys: String, CodingKey {
        case pendingDoctors = "pending_doctors"
        case approvedDoctors = "approved_doctors"
        case rejectedDoctors = "rejected_doctors"
        case totalPatients = "total_patients"
        case totalEvaluations = "total_evaluations"
        case totalAppointments = "total_appointments"
    }
}

struct AdminOverviewData: Codable {
    let stats: AdminSystemStats
    let pendingDoctors: [DoctorRequestItem]
    let approvedDoctors: [DoctorRequestItem]
    let rejectedDoctors: [DoctorRequestItem]
    let patients: [AdminPatientSummary]
    
    enum CodingKeys: String, CodingKey {
        case stats
        case pendingDoctors = "pending_doctors"
        case approvedDoctors = "approved_doctors"
        case rejectedDoctors = "rejected_doctors"
        case patients
    }
}
