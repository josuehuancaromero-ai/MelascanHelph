import SwiftUI

struct ScheduleAndReportsView: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
    
    @State private var subTab = 0 // 0 = Agenda y Horarios, 1 = Reportes e Historial
    
    // Formulario Horario
    @State private var specialty = "Dermatologia"
    @State private var selectedWeekdays: Set<Int> = [1, 3, 5]
    @State private var startTime = "09:00"
    @State private var endTime = "13:00"
    @State private var durationStr = "30"
    @State private var site = "Consultorio Central"
    @State private var validFrom = "2026-11-30"
    @State private var validUntil = ""
    
    // Modo Calendario
    @State private var calendarMode = "day" // day, week, month, validity
    
    // Formulario Ausencia
    @State private var absenceStart = "2026-12-24"
    @State private var absenceEnd = "2026-12-26"
    @State private var absenceReason = "Feriado / Vacaciones"
    
    // Filtro Reportes
    @State private var reportFrom = "2026-10-01"
    @State private var reportTo = "2026-12-31"
    
    let daysOfWeek: [(Int, String)] = [
        (1, "Lun"), (2, "Mar"), (3, "Mié"), (4, "Jue"), (5, "Vie"), (6, "Sáb"), (7, "Dom")
    ]
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    Picker("Sección", selection: $subTab) {
                        Text("Agenda y Horarios").tag(0)
                        Text("Reportes e Historial").tag(1)
                    }
                    .pickerStyle(.segmented)
                    
                    if subTab == 0 {
                        addAvailabilityCard
                        activeSchedulesCard
                        calendarCard
                        absencesCard
                    } else {
                        reportsSectionCard
                    }
                }
                .padding()
            }
            .background(DoctorTheme.background)
            .navigationTitle(subTab == 0 ? "Agenda y Horarios" : "Reportes e Historial")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    DoctorAvatarButton()
                }
            }
            .onAppear {
                if let sp = vm.currentDoctor?.professionalSpecialty, !sp.isEmpty {
                    specialty = sp
                }
            }
        }
    }
    
    // MARK: - 1. Agregar Disponibilidad
    
    private var addAvailabilityCard: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                Image(systemName: "calendar.badge.plus")
                    .foregroundColor(DoctorTheme.primary)
                Text("Agregar disponibilidad")
                    .font(.headline)
                    .foregroundColor(DoctorTheme.ink)
            }
            
            VStack(alignment: .leading, spacing: 4) {
                Text("Especialidad")
                    .font(.caption).foregroundColor(.secondary)
                TextField("Dermatología", text: $specialty)
                    .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
            }
            
            VStack(alignment: .leading, spacing: 6) {
                Text("Días de atención")
                    .font(.caption).foregroundColor(.secondary)
                HStack(spacing: 6) {
                    ForEach(daysOfWeek, id: \.0) { dayNum, label in
                        let isSelected = selectedWeekdays.contains(dayNum)
                        Button {
                            if isSelected {
                                selectedWeekdays.remove(dayNum)
                            } else {
                                selectedWeekdays.insert(dayNum)
                            }
                        } label: {
                            Text(label)
                                .font(.caption2)
                                .fontWeight(.bold)
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 8)
                                .background(isSelected ? DoctorTheme.primary : DoctorTheme.primaryLight)
                                .foregroundColor(isSelected ? .white : DoctorTheme.primary)
                                .cornerRadius(8)
                        }
                    }
                }
            }
            
            HStack(spacing: 10) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("Desde (HH:mm)").font(.caption2).foregroundColor(.secondary)
                    TextField("09:00", text: $startTime)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
                VStack(alignment: .leading, spacing: 4) {
                    Text("Hasta (HH:mm)").font(.caption2).foregroundColor(.secondary)
                    TextField("13:00", text: $endTime)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
            }
            
            HStack(spacing: 10) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("Minutos por cita").font(.caption2).foregroundColor(.secondary)
                    TextField("30", text: $durationStr)
                        .keyboardType(.numberPad)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
                VStack(alignment: .leading, spacing: 4) {
                    Text("Sede").font(.caption2).foregroundColor(.secondary)
                    TextField("Consultorio", text: $site)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
            }
            
            HStack(spacing: 10) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("Vigente desde").font(.caption2).foregroundColor(.secondary)
                    TextField("YYYY-MM-DD", text: $validFrom)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
                VStack(alignment: .leading, spacing: 4) {
                    Text("Vigente hasta (opc.)").font(.caption2).foregroundColor(.secondary)
                    TextField("YYYY-MM-DD", text: $validUntil)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
            }
            
            Button {
                guard !selectedWeekdays.isEmpty else { return }
                vm.addSchedules(
                    specialty: specialty,
                    weekdays: Array(selectedWeekdays),
                    startTime: startTime,
                    endTime: endTime,
                    durationMinutes: Int(durationStr) ?? 30,
                    site: site,
                    validFrom: validFrom,
                    validUntil: validUntil.isEmpty ? nil : validUntil
                )
            } label: {
                Text("Guardar horario")
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 13)
                    .background(DoctorTheme.headerGradient)
                    .foregroundColor(.white)
                    .cornerRadius(12)
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - 2. Horarios Activos
    
    private var activeSchedulesCard: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("Horarios de atención activos")
                .font(.headline)
                .foregroundColor(DoctorTheme.ink)
            
            if vm.schedules.isEmpty {
                Text("No tienes horarios configurados.")
                    .font(.caption).foregroundColor(.secondary)
            } else {
                ForEach(vm.schedules) { sched in
                    HStack {
                        VStack(alignment: .leading, spacing: 2) {
                            Text("\(sched.weekdayName) · \(sched.horaInicio) a \(sched.horaFin)")
                                .font(.subheadline)
                                .fontWeight(.bold)
                            Text("\(sched.especialidad) · \(sched.duracionMinutos) min · \(sched.sede ?? "Consultorio")")
                                .font(.caption)
                                .foregroundColor(.secondary)
                        }
                        Spacer()
                        Button(role: .destructive) {
                            vm.removeSchedule(id: sched.id)
                        } label: {
                            Image(systemName: "trash")
                                .font(.caption)
                        }
                    }
                    .padding(10)
                    .background(Color(UIColor.tertiarySystemBackground))
                    .cornerRadius(10)
                }
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - 3. Calendario de Citas (Día, Semana, Mes, Toda la vigencia)
    
    private var calendarCard: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("Calendario de citas")
                .font(.headline)
                .foregroundColor(DoctorTheme.ink)
            
            Picker("Período", selection: $calendarMode) {
                Text("Día").tag("day")
                Text("Semana").tag("week")
                Text("Mes").tag("month")
                Text("Vigencia").tag("validity")
            }
            .pickerStyle(.segmented)
            
            ForEach(vm.appointments.filter { $0.doctorId == vm.currentDoctor?.id }) { appt in
                HStack {
                    VStack(alignment: .leading, spacing: 2) {
                        Text(appt.patientName)
                            .font(.subheadline)
                            .fontWeight(.bold)
                        Text("\(appt.startsAt) · \(appt.specialty)")
                            .font(.caption)
                            .foregroundColor(.secondary)
                    }
                    Spacer()
                    Text(DoctorTheme.displayStatus(appt.status))
                        .font(.caption2)
                        .fontWeight(.bold)
                        .padding(.horizontal, 9)
                        .padding(.vertical, 4)
                        .background(DoctorTheme.statusColor(for: appt.status).opacity(0.14))
                        .foregroundColor(DoctorTheme.statusColor(for: appt.status))
                        .clipShape(Capsule())
                }
                .padding(10)
                .background(Color(UIColor.tertiarySystemBackground))
                .cornerRadius(10)
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - 4. Vacaciones / Día no laborable
    
    private var absencesCard: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("Vacaciones / día no laborable")
                .font(.headline)
                .foregroundColor(DoctorTheme.ink)
            
            HStack(spacing: 10) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("Desde").font(.caption2).foregroundColor(.secondary)
                    TextField("YYYY-MM-DD", text: $absenceStart)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
                VStack(alignment: .leading, spacing: 4) {
                    Text("Hasta").font(.caption2).foregroundColor(.secondary)
                    TextField("YYYY-MM-DD", text: $absenceEnd)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
            }
            
            TextField("Motivo (opcional)", text: $absenceReason)
                .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
            
            Button {
                vm.addAbsence(startsOn: absenceStart, endsOn: absenceEnd, reason: absenceReason)
            } label: {
                Text("Registrar ausencia")
                    .font(.caption)
                    .fontWeight(.bold)
                    .padding(.horizontal, 14)
                    .padding(.vertical, 9)
                    .background(DoctorTheme.primaryLight)
                    .foregroundColor(DoctorTheme.primary)
                    .cornerRadius(10)
            }
            
            if !vm.absences.isEmpty {
                Divider()
                Text("Ausencias registradas")
                    .font(.caption)
                    .fontWeight(.bold)
                ForEach(vm.absences) { abs in
                    HStack {
                        Image(systemName: "calendar.badge.minus")
                            .foregroundColor(.orange)
                        Text("\(abs.startsOn) al \(abs.endsOn)")
                            .font(.caption)
                            .fontWeight(.semibold)
                        if let r = abs.reason {
                            Text("· \(r)")
                                .font(.caption)
                                .foregroundColor(.secondary)
                        }
                        Spacer()
                    }
                }
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - 5. Reportes e Historial de Atenciones
    
    private var reportsSectionCard: some View {
        let docAppts = vm.appointments.filter { $0.doctorId == vm.currentDoctor?.id }
        return VStack(alignment: .leading, spacing: 14) {
            HStack {
                Image(systemName: "chart.bar.xaxis")
                    .foregroundColor(DoctorTheme.primary)
                Text("Historial de atenciones")
                    .font(.headline)
                    .foregroundColor(DoctorTheme.ink)
            }
            
            HStack(spacing: 10) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("Desde").font(.caption2).foregroundColor(.secondary)
                    TextField("YYYY-MM-DD", text: $reportFrom)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
                VStack(alignment: .leading, spacing: 4) {
                    Text("Hasta").font(.caption2).foregroundColor(.secondary)
                    TextField("YYYY-MM-DD", text: $reportTo)
                        .padding(10).background(Color(UIColor.tertiarySystemFill)).cornerRadius(10)
                }
            }
            
            HStack(spacing: 12) {
                reportMetricBox(title: "Total citas", count: docAppts.count, color: DoctorTheme.primary)
                reportMetricBox(title: "Atendidas", count: docAppts.filter { $0.status == "Finalizada" }.count, color: DoctorTheme.statusFinished)
                reportMetricBox(title: "En cola", count: docAppts.filter { ["Pendiente", "EsperandoDoctor"].contains($0.status) }.count, color: DoctorTheme.statusPending)
            }
            
            Divider()
            
            ForEach(docAppts) { appt in
                VStack(alignment: .leading, spacing: 6) {
                    HStack {
                        Text(appt.patientName)
                            .font(.subheadline)
                            .fontWeight(.bold)
                        Spacer()
                        Text(DoctorTheme.displayStatus(appt.status))
                            .font(.caption2)
                            .fontWeight(.bold)
                            .padding(.horizontal, 8)
                            .padding(.vertical, 3)
                            .background(DoctorTheme.statusColor(for: appt.status).opacity(0.14))
                            .foregroundColor(DoctorTheme.statusColor(for: appt.status))
                            .clipShape(Capsule())
                    }
                    Text("\(appt.startsAt) · \(appt.specialty)")
                        .font(.caption)
                        .foregroundColor(.secondary)
                    if let diag = appt.consultation?.diagnosticoTexto, !diag.isEmpty {
                        Text("Diagnóstico: \(diag) (\(appt.consultation?.diagnosticoCie10 ?? "CIE-10"))")
                            .font(.caption)
                            .fontWeight(.semibold)
                            .foregroundColor(DoctorTheme.primary)
                    } else if let reason = appt.reason {
                        Text("Motivo: \(reason)")
                            .font(.caption)
                            .foregroundColor(.secondary)
                    }
                }
                .padding(12)
                .background(Color(UIColor.tertiarySystemBackground))
                .cornerRadius(12)
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    private func reportMetricBox(title: String, count: Int, color: Color) -> some View {
        VStack(spacing: 4) {
            Text("\(count)")
                .font(.title2)
                .fontWeight(.heavy)
                .foregroundColor(color)
            Text(title)
                .font(.caption2)
                .foregroundColor(.secondary)
        }
        .frame(maxWidth: .infinity)
        .padding(.vertical, 10)
        .background(color.opacity(0.08))
        .cornerRadius(12)
    }
}
