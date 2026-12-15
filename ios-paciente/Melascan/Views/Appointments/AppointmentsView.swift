import SwiftUI

struct AppointmentsView: View {
    @EnvironmentObject var apptVM: AppointmentsViewModel
    @State private var showBookAppointment = false
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    if let successMsg = apptVM.bookingSuccessMessage {
                        HStack(alignment: .center, spacing: 12) {
                            Image(systemName: "checkmark.seal.fill")
                                .font(.title2)
                                .foregroundColor(AppTheme.riskLow)
                            VStack(alignment: .leading, spacing: 2) {
                                Text("Cita confirmada")
                                    .font(.subheadline)
                                    .fontWeight(.bold)
                                    .foregroundColor(AppTheme.primaryDark)
                                Text(successMsg)
                                    .font(.caption)
                                    .foregroundColor(.secondary)
                            }
                            Spacer()
                            Button {
                                withAnimation {
                                    apptVM.bookingSuccessMessage = nil
                                }
                            } label: {
                                Image(systemName: "xmark.circle.fill")
                                    .foregroundColor(.secondary.opacity(0.6))
                            }
                        }
                        .padding(14)
                        .background(AppTheme.riskLow.opacity(0.10))
                        .cornerRadius(16)
                        .overlay(
                            RoundedRectangle(cornerRadius: 16)
                                .stroke(AppTheme.riskLow.opacity(0.35), lineWidth: 1)
                        )
                        .transition(.move(edge: .top).combined(with: .opacity))
                    }
                    
                    // Banner de agendamiento
                    bookingBanner
                    
                    // Listado de citas
                    appointmentsListSection
                }
                .padding()
            }
            .background(AppTheme.background)
            .navigationTitle("Mis Citas")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    HStack(spacing: 12) {
                        Button {
                            showBookAppointment = true
                        } label: {
                            Image(systemName: "calendar.badge.plus")
                        }
                        
                        ProfileAvatarButton()
                    }
                }
            }
            .refreshable {
                await apptVM.refresh()
            }
            .sheet(isPresented: $showBookAppointment) {
                BookAppointmentView()
            }
        }
    }
    
    // MARK: - Subviews
    
    private let brandTeal = Color(red: 0.043, green: 0.294, blue: 0.357) // #0B4B5B
    
    private var bookingBanner: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack(alignment: .center, spacing: 14) {
                ZStack {
                    RoundedRectangle(cornerRadius: 14)
                        .fill(brandTeal.opacity(0.10))
                        .frame(width: 52, height: 52)
                    Image(systemName: "calendar.badge.checkmark")
                        .font(.system(size: 24, weight: .semibold))
                        .foregroundColor(brandTeal)
                }
                
                VStack(alignment: .leading, spacing: 4) {
                    Text("Consulta con Especialistas")
                        .font(.headline)
                        .fontWeight(.bold)
                        .foregroundColor(AppTheme.primaryDark)
                    Text("Elige dermatólogo, día y horario en segundos.")
                        .font(.caption)
                        .foregroundColor(.secondary)
                }
                Spacer()
            }
            
            Button {
                showBookAppointment = true
            } label: {
                HStack(spacing: 8) {
                    Image(systemName: "plus.circle.fill")
                    Text("Agendar Nueva Cita")
                        .fontWeight(.bold)
                }
                .font(.subheadline)
                .frame(maxWidth: .infinity)
                .padding(.vertical, 14)
                .background(brandTeal)
                .foregroundColor(.white)
                .cornerRadius(13)
                .shadow(color: brandTeal.opacity(0.20), radius: 8, x: 0, y: 4)
            }
        }
        .padding(18)
        .background(Color.white)
        .cornerRadius(20)
        .overlay(RoundedRectangle(cornerRadius: 20).stroke(Color.black.opacity(0.06), lineWidth: 1))
        .shadow(color: .black.opacity(0.03), radius: 10, x: 0, y: 4)
    }
    
    private var appointmentsListSection: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                Image(systemName: "list.bullet.clipboard")
                    .foregroundColor(AppTheme.primary)
                Text("Historial y Próximas Citas")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
                Spacer()
                if !apptVM.appointments.isEmpty {
                    Text("\(apptVM.appointments.count)")
                        .font(.caption)
                        .fontWeight(.bold)
                        .padding(.horizontal, 9)
                        .padding(.vertical, 3)
                        .background(AppTheme.primaryLight)
                        .foregroundColor(AppTheme.primary)
                        .clipShape(Capsule())
                }
            }
            
            if apptVM.appointments.isEmpty {
                VStack(spacing: 10) {
                    Image(systemName: "calendar.badge.clock")
                        .font(.system(size: 36))
                        .foregroundColor(AppTheme.primary.opacity(0.6))
                    Text("No tienes citas agendadas todavía.")
                        .font(.subheadline)
                        .foregroundColor(.secondary)
                }
                .padding(28)
                .frame(maxWidth: .infinity)
                .clinicalCard()
            } else {
                ForEach(apptVM.appointments) { appt in
                    appointmentCard(appt: appt)
                }
            }
        }
    }
    
    private func appointmentCard(appt: Appointment) -> some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack(alignment: .top, spacing: 12) {
                // Bloque visual de fecha/hora
                VStack(spacing: 2) {
                    Image(systemName: "clock.fill")
                        .font(.caption)
                        .foregroundColor(AppTheme.primary)
                    Text(String(appt.inicioAt.suffix(5)))
                        .font(.subheadline)
                        .fontWeight(.heavy)
                        .foregroundColor(AppTheme.primaryDark)
                    Text(String(appt.inicioAt.prefix(10)))
                        .font(.system(size: 9, weight: .semibold))
                        .foregroundColor(.secondary)
                }
                .padding(.horizontal, 10)
                .padding(.vertical, 10)
                .background(AppTheme.primaryLight)
                .cornerRadius(12)
                
                VStack(alignment: .leading, spacing: 4) {
                    HStack {
                        Text(appt.specialty)
                            .font(.subheadline)
                            .fontWeight(.bold)
                            .foregroundColor(AppTheme.primaryDark)
                        Spacer()
                        statusBadge(for: appt.estado)
                    }
                    
                    if let doc = appt.doctorName {
                        Label(doc, systemImage: "stethoscope")
                            .font(.caption)
                            .foregroundColor(.secondary)
                    }
                    
                    if let motivo = appt.motivoConsulta, !motivo.isEmpty {
                        Text(motivo)
                            .font(.caption)
                            .foregroundColor(.primary)
                            .padding(.top, 2)
                            .lineLimit(2)
                    }
                }
            }
        }
        .padding(14)
        .clinicalCard(cornerRadius: 16)
    }
    
    private func statusBadge(for estado: String) -> some View {
        let (color, text): (Color, String) = {
            switch estado.lowercased() {
            case "pendiente": return (.orange, "Pendiente")
            case "entriaje": return (.blue, "En Triaje")
            case "esperandodoctor": return (.purple, "En Espera")
            case "enconsulta": return (AppTheme.accent, "En Consulta")
            case "finalizada": return (AppTheme.riskLow, "Finalizada")
            case "cancelada": return (AppTheme.riskHigh, "Cancelada")
            default: return (.gray, estado)
            }
        }()
        
        return HStack(spacing: 4) {
            Circle().fill(color).frame(width: 6, height: 6)
            Text(text)
        }
        .font(.caption2)
        .fontWeight(.bold)
        .padding(.horizontal, 9)
        .padding(.vertical, 4)
        .background(color.opacity(0.12))
        .foregroundColor(color)
        .clipShape(Capsule())
    }
}
