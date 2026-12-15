import Foundation

struct Appointment: Identifiable, Codable {
    let id: Int
    let patientId: Int
    let doctorId: Int?
    let doctorName: String?
    let specialty: String
    let inicioAt: String
    let finAt: String?
    let estado: String // Pendiente, EnTriaje, EsperandoDoctor, EnConsulta, Finalizada, Cancelada
    let motivoConsulta: String?
    
    enum CodingKeys: String, CodingKey {
        case id
        case patientId = "paciente_id"
        case doctorId = "medico_id"
        case doctorName = "medico_nombre"
        case specialty = "especialidad"
        case inicioAt = "inicio_at"
        case finAt = "fin_at"
        case estado
        case motivoConsulta = "motivo_consulta"
    }
}
