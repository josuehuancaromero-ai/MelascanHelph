import Foundation

class AppointmentsViewModel: ObservableObject {
    @Published var appointments: [Appointment] = []
    @Published var availableDoctors: [MobileDoctorDTO] = []
    @Published var isLoading: Bool = false
    @Published var errorMessage: String?
    @Published var bookingSuccessMessage: String?
    
    private(set) var activeUserId: Int = 0
    
    func configureForUser(userId: Int) {
        self.activeUserId = userId
        self.appointments = []
        
        Task {
            await refresh()
        }
    }
    
    func refresh() async {
        guard activeUserId > 0 else { return }
        await MainActor.run { isLoading = true }
        
        do {
            async let docsTask = APIService.shared.fetchDoctors()
            async let apptsTask = APIService.shared.fetchAppointments()
            let (doctors, remoteAppts) = try await (docsTask, apptsTask)
            
            await MainActor.run {
                self.availableDoctors = doctors
                self.appointments = remoteAppts
                self.isLoading = false
            }
        } catch {
            await MainActor.run {
                self.errorMessage = error.localizedDescription
                self.isLoading = false
            }
        }
    }
    
    @discardableResult
    func bookAppointment(doctorId: Int?, specialty: String, doctorName: String, date: Date, reason: String) async -> Bool {
        await MainActor.run {
            isLoading = true
            errorMessage = nil
            bookingSuccessMessage = nil
        }
        do {
            let remoteAppt = try await APIService.shared.storeAppointment(
                doctorId: doctorId,
                doctorName: doctorName,
                specialty: specialty,
                date: date,
                reason: reason
            )
            let formattedDate = date.formatted(.dateTime.day().month(.abbreviated).hour().minute().locale(Locale(identifier: "es_BO")))
            await MainActor.run {
                self.appointments.insert(remoteAppt, at: 0)
                self.isLoading = false
                self.bookingSuccessMessage = "¡Tu cita con \(doctorName) para el \(formattedDate) ya está hecha!"
                PatientNotificationManager.shared.triggerAppointmentBookedBanner(doctorName: doctorName, date: date)
            }
            return true
        } catch {
            await MainActor.run {
                self.errorMessage = error.localizedDescription
                self.isLoading = false
            }
            return false
        }
    }
}
