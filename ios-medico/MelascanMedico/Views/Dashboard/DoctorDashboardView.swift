import SwiftUI

struct DoctorDashboardView: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
    @ObservedObject var api = DoctorAPIService.shared
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // Encabezado del Médico con indicador de conexión en vivo
                    doctorHeaderCard
                    
                    // Aviso en vivo si existe
                    if let banner = vm.statusBanner {
                        HStack(spacing: 10) {
                            Image(systemName: "bell.badge.fill")
                                .foregroundColor(DoctorTheme.primary)
                            Text(banner)
                                .font(.caption)
                                .fontWeight(.semibold)
                            Spacer()
                            Button {
                                vm.statusBanner = nil
                            } label: {
                                Image(systemName: "xmark.circle.fill")
                                    .foregroundColor(.secondary)
                            }
                        }
                        .padding(12)
                        .background(DoctorTheme.primaryLight)
                        .cornerRadius(14)
                    }
                    
                    // 4 Tarjetas Estadísticas (Pacientes atendidos, En espera, Pendientes, Siguiente en cola)
                    statsGridSection
                    
                    // Agenda y Cola de Atención
                    queueSection
                }
                .padding()
            }
            .background(DoctorTheme.background)
            .navigationTitle("Dashboard")
            .navigationBarTitleDisplayMode(.large)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    HStack(spacing: 12) {
                        Button {
                            Task { await vm.refreshFromBackend() }
                        } label: {
                            Image(systemName: "arrow.clockwise")
                        }
                        
                        DoctorAvatarButton()
                    }
                }
            }
            .refreshable {
                await vm.refreshFromBackend()
            }
        }
    }
    
    // MARK: - Subviews
    
    private var doctorHeaderCard: some View {
        HStack(spacing: 14) {
            Image("MelascanLogo")
                .resizable()
                .scaledToFit()
                .frame(width: 54, height: 54)
                .shadow(color: .black.opacity(0.18), radius: 5, x: 0, y: 2)
            
            VStack(alignment: .leading, spacing: 4) {
                HStack(spacing: 6) {
                    Circle()
                        .fill(api.isBackendOnline ? DoctorTheme.statusFinished : DoctorTheme.statusPending)
                        .frame(width: 7, height: 7)
                    Text("PORTAL DEL ESPECIALISTA")
                        .font(.caption2)
                        .fontWeight(.bold)
                        .tracking(1.1)
                        .foregroundColor(.white.opacity(0.8))
                }
                Text(vm.currentDoctor?.name ?? "Especialista")
                    .font(.title3)
                    .fontWeight(.heavy)
                    .foregroundColor(.white)
                Text("\(vm.currentDoctor?.professionalSpecialty ?? "Dermatología") · Mat. \(vm.currentDoctor?.medicalLicenseNumber ?? "CMP")")
                    .font(.caption)
                    .foregroundColor(.white.opacity(0.88))
            }
            Spacer()
        }
        .padding(18)
        .background(DoctorTheme.headerGradient)
        .cornerRadius(20)
        .shadow(color: DoctorTheme.primary.opacity(0.26), radius: 12, x: 0, y: 6)
    }
    
    private var statsGridSection: some View {
        let cols = [GridItem(.flexible(), spacing: 12), GridItem(.flexible(), spacing: 12)]
        return LazyVGrid(columns: cols, spacing: 12) {
            statCard(
                title: "Atendidos",
                value: "\(vm.statAttendedCount)",
                subtitle: "Jornada activa",
                icon: "checkmark.circle.fill",
                color: DoctorTheme.statusFinished
            )
            
            statCard(
                title: "En espera",
                value: "\(vm.statWaitingCount)",
                subtitle: "Listos para llamado",
                icon: "person.wave.2.fill",
                color: DoctorTheme.statusWaiting
            )
            
            statCard(
                title: "Pendientes",
                value: "\(vm.statPendingCount)",
                subtitle: "Llamado directo",
                icon: "clock.badge.exclamationmark.fill",
                color: DoctorTheme.statusPending
            )
            
            statCard(
                title: "Siguiente en cola",
                value: vm.nextCallableAppointment?.patientName ?? "—",
                subtitle: vm.nextCallableAppointment != nil ? "Hora \(vm.nextCallableAppointment!.timeOnly)" : "Sin pacientes",
                icon: "bell.fill",
                color: DoctorTheme.primary,
                isTextValue: true
            )
        }
    }
    
    private func statCard(title: String, value: String, subtitle: String, icon: String, color: Color, isTextValue: Bool = false) -> some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack {
                Text(title)
                    .font(.caption)
                    .fontWeight(.semibold)
                    .foregroundColor(.secondary)
                    .lineLimit(1)
                Spacer()
                ZStack {
                    Circle()
                        .fill(color.opacity(0.14))
                        .frame(width: 28, height: 28)
                    Image(systemName: icon)
                        .font(.caption)
                        .foregroundColor(color)
                }
            }
            
            Text(value)
                .font(isTextValue ? .subheadline : .title)
                .fontWeight(.heavy)
                .foregroundColor(DoctorTheme.ink)
                .lineLimit(1)
            
            Text(subtitle)
                .font(.caption2)
                .foregroundColor(.secondary)
                .lineLimit(1)
        }
        .padding(14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .doctorCard(cornerRadius: 16)
    }
    
    private var queueSection: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                VStack(alignment: .leading, spacing: 2) {
                    Text("Agenda y cola de atención")
                        .font(.headline)
                        .foregroundColor(DoctorTheme.ink)
                    Text("Pacientes asignados para la jornada, estado en vivo.")
                        .font(.caption)
                        .foregroundColor(.secondary)
                }
                Spacer()
                Toggle("Filtrar fecha", isOn: $vm.filterByDate)
                    .labelsHidden()
                    .tint(DoctorTheme.primary)
            }
            
            if vm.filterByDate {
                DatePicker("Fecha de jornada", selection: $vm.selectedDate, displayedComponents: .date)
                    .font(.subheadline)
            }
            
            // Botón principal: Llamar siguiente paciente
            Button {
                vm.callNextPatient()
            } label: {
                HStack(spacing: 8) {
                    Image(systemName: "megaphone.fill")
                    Text("Llamar siguiente paciente")
                        .fontWeight(.bold)
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 14)
                .background(DoctorTheme.headerGradient)
                .foregroundColor(.white)
                .cornerRadius(14)
                .shadow(color: DoctorTheme.primary.opacity(0.24), radius: 8, x: 0, y: 4)
            }
            
            Divider()
            
            if vm.filteredAppointments.isEmpty {
                VStack(spacing: 8) {
                    Image(systemName: "calendar.badge.clock")
                        .font(.title)
                        .foregroundColor(.secondary)
                    Text("No hay citas para esta fecha.")
                        .font(.subheadline)
                        .foregroundColor(.secondary)
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 24)
            } else {
                ForEach(vm.filteredAppointments) { item in
                    queueRow(item: item)
                }
            }
        }
        .padding(18)
        .doctorCard()
    }
    
    private func queueRow(item: DoctorAppointment) -> some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack(alignment: .top, spacing: 12) {
                // Bloque de hora lateral
                VStack(spacing: 2) {
                    Text(item.timeOnly)
                        .font(.subheadline)
                        .fontWeight(.heavy)
                        .foregroundColor(DoctorTheme.primary)
                    Text(item.dateOnly.suffix(5))
                        .font(.system(size: 10, weight: .semibold))
                        .foregroundColor(.secondary)
                }
                .padding(.horizontal, 10)
                .padding(.vertical, 8)
                .background(DoctorTheme.primaryLight)
                .cornerRadius(10)
                
                VStack(alignment: .leading, spacing: 4) {
                    HStack {
                        Text(item.patientName)
                            .font(.subheadline)
                            .fontWeight(.bold)
                            .foregroundColor(DoctorTheme.ink)
                        Spacer()
                        statusChip(item.status)
                    }
                    Text(item.specialty)
                        .font(.caption)
                        .foregroundColor(.secondary)
                    
                    if let reason = item.reason, !reason.isEmpty {
                        Text(reason)
                            .font(.caption)
                            .foregroundColor(.primary.opacity(0.8))
                            .lineLimit(2)
                            .padding(.top, 2)
                    }
                }
            }
            
            HStack(spacing: 10) {
                if ["Pendiente", "EsperandoDoctor"].contains(item.status) {
                    Button {
                        vm.callPatient(appointmentId: item.id)
                    } label: {
                        Label("Llamar", systemImage: "phone.arrow.up.right.fill")
                            .font(.caption)
                            .fontWeight(.bold)
                            .padding(.horizontal, 12)
                            .padding(.vertical, 8)
                            .background(DoctorTheme.primary)
                            .foregroundColor(.white)
                            .cornerRadius(9)
                    }
                } else if item.status == "EnConsulta" {
                    Button {
                        vm.openConsultation(appointment: item)
                    } label: {
                        Label("Abrir ficha", systemImage: "doc.text.magnifyingglass")
                            .font(.caption)
                            .fontWeight(.bold)
                            .padding(.horizontal, 12)
                            .padding(.vertical, 8)
                            .background(DoctorTheme.statusInConsult)
                            .foregroundColor(.white)
                            .cornerRadius(9)
                    }
                }
                
                Button {
                    vm.openPatientHistoryFromQueue(patientId: item.patientId)
                } label: {
                    Label("Historia", systemImage: "clock.arrow.circlepath")
                        .font(.caption)
                        .fontWeight(.semibold)
                        .padding(.horizontal, 12)
                        .padding(.vertical, 8)
                        .background(DoctorTheme.primaryLight)
                        .foregroundColor(DoctorTheme.primary)
                        .cornerRadius(9)
                }
                
                Spacer()
            }
        }
        .padding(14)
        .background(Color(UIColor.tertiarySystemBackground))
        .cornerRadius(14)
        .overlay(RoundedRectangle(cornerRadius: 14).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    private func statusChip(_ status: String) -> some View {
        let color = DoctorTheme.statusColor(for: status)
        return HStack(spacing: 4) {
            Circle().fill(color).frame(width: 6, height: 6)
            Text(DoctorTheme.displayStatus(status))
        }
        .font(.caption2)
        .fontWeight(.bold)
        .padding(.horizontal, 9)
        .padding(.vertical, 4)
        .background(color.opacity(0.14))
        .foregroundColor(color)
        .clipShape(Capsule())
    }
}
