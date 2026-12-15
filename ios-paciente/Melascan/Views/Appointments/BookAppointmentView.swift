import SwiftUI

struct BookAppointmentView: View {
    @EnvironmentObject var apptVM: AppointmentsViewModel
    @Environment(\.dismiss) private var dismiss
    var preselectedDoctorId: Int? = nil
    
    @State private var specialty: String = "Dermatología clínica"
    @State private var selectedDoctorId: Int? = nil
    @State private var selectedDayOffset: Int = 1 // Mañana por defecto
    @State private var useCustomCalendar: Bool = false
    @State private var customCalendarDate: Date = Calendar.current.date(byAdding: .day, value: 1, to: Date()) ?? Date()
    @State private var selectedTimeSlot: String = "10:00"
    @State private var reason: String = "Control dermatológico y revisión de lunar evaluado en Melascan"
    @State private var isSubmitting: Bool = false
    
    private let brandTeal = Color(red: 0.043, green: 0.294, blue: 0.357) // #0B4B5B
    
    private let specialties: [(label: String, value: String, icon: String)] = [
        ("Dermatología clínica", "Dermatología clínica", "stethoscope"),
        ("Dermatología quirúrgica", "Dermatología quirúrgica", "cross.case.fill"),
        ("Dermatología estética o cosmética", "Dermatología estética o cosmética", "sparkles")
    ]
    
    private let morningSlots = ["08:30", "09:00", "09:30", "10:00", "10:30", "11:00", "11:30"]
    private let afternoonSlots = ["14:30", "15:00", "15:30", "16:00", "16:30", "17:00", "17:30"]
    
    private let quickReasons = [
        "Revisión de evaluación ABCDE",
        "Control de evolución de lunar",
        "Aparición de mancha nueva",
        "Chequeo dermatológico anual"
    ]
    
    private var selectedDoctor: MobileDoctorDTO? {
        if let id = selectedDoctorId {
            return apptVM.availableDoctors.first(where: { $0.id == id })
        }
        return apptVM.availableDoctors.first
    }
    
    private var computedAppointmentDate: Date {
        let cal = Calendar.current
        let baseDay = useCustomCalendar
            ? customCalendarDate
            : (cal.date(byAdding: .day, value: selectedDayOffset, to: Date()) ?? Date())
        
        let parts = selectedTimeSlot.split(separator: ":")
        let hour = Int(parts.first ?? "10") ?? 10
        let minute = Int(parts.last ?? "00") ?? 0
        
        return cal.date(bySettingHour: hour, minute: minute, second: 0, of: baseDay) ?? baseDay
    }
    
    var body: some View {
        NavigationStack {
            VStack(spacing: 0) {
                ScrollView(showsIndicators: false) {
                    VStack(alignment: .leading, spacing: 22) {
                        // 1. Especialidad en píldoras interactivas
                        specialtySection
                        
                        // 2. Tarjetas visuales de Especialistas verificados
                        doctorSelectionSection
                        
                        // 3. Selector rápido de Día + Bloques de Hora
                        dateAndTimeSection
                        
                        // 4. Motivo de consulta con sugerencias de 1 toque
                        reasonSection
                    }
                    .padding(20)
                    .padding(.bottom, 12)
                }
                
                // Barra inferior fija con resumen claro y botón principal
                bottomConfirmationBar
            }
            .background(Color(red: 0.97, green: 0.98, blue: 0.99).ignoresSafeArea())
            .navigationTitle("Agendar Cita")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Cerrar") { dismiss() }
                        .foregroundColor(.secondary)
                }
            }
            .onAppear {
                if apptVM.availableDoctors.isEmpty {
                    Task { await apptVM.refresh() }
                }
                applyInitialDoctorSelection()
            }
            .onChange(of: apptVM.availableDoctors.count) { _, _ in
                if selectedDoctorId == nil {
                    applyInitialDoctorSelection()
                }
            }
        }
    }
    
    private func applyInitialDoctorSelection() {
        if let preId = preselectedDoctorId,
           let doc = apptVM.availableDoctors.first(where: { $0.id == preId }) {
            selectedDoctorId = doc.id
            if specialties.contains(where: { $0.value.lowercased() == doc.specialty.lowercased() }) {
                specialty = doc.specialty
            }
        } else if let firstDoc = apptVM.availableDoctors.first {
            selectedDoctorId = firstDoc.id
            if specialties.contains(where: { $0.value.lowercased() == firstDoc.specialty.lowercased() }) {
                specialty = firstDoc.specialty
            }
        }
    }
    
    // MARK: - 1. Sección de Especialidad
    
    private var specialtySection: some View {
        VStack(alignment: .leading, spacing: 10) {
            sectionHeader(number: "1", title: "Especialidad", subtitle: "Área de atención clínica")
            
            ScrollView(.horizontal, showsIndicators: false) {
                HStack(spacing: 10) {
                    ForEach(specialties, id: \.value) { item in
                        let isSelected = specialty.lowercased() == item.value.lowercased()
                        Button {
                            withAnimation(.easeInOut(duration: 0.18)) {
                                specialty = item.value
                            }
                        } label: {
                            HStack(spacing: 7) {
                                Image(systemName: item.icon)
                                    .font(.caption.weight(.semibold))
                                Text(item.label)
                                    .font(.subheadline)
                                    .fontWeight(.semibold)
                            }
                            .padding(.horizontal, 14)
                            .padding(.vertical, 10)
                            .background(isSelected ? brandTeal : Color.white)
                            .foregroundColor(isSelected ? .white : AppTheme.primaryDark)
                            .clipShape(Capsule())
                            .overlay(
                                Capsule()
                                    .stroke(isSelected ? brandTeal : Color.black.opacity(0.08), lineWidth: 1)
                            )
                            .shadow(color: isSelected ? brandTeal.opacity(0.18) : .clear, radius: 6, x: 0, y: 3)
                        }
                        .buttonStyle(.plain)
                    }
                }
                .padding(.vertical, 2)
            }
        }
    }
    
    // MARK: - 2. Sección de Especialista
    
    private var doctorSelectionSection: some View {
        VStack(alignment: .leading, spacing: 12) {
            sectionHeader(number: "2", title: "Especialista", subtitle: "Médicos verificados y habilitados")
            
            if apptVM.availableDoctors.isEmpty {
                HStack(spacing: 12) {
                    Image(systemName: "person.crop.circle.badge.clock")
                        .font(.title2)
                        .foregroundColor(brandTeal)
                    VStack(alignment: .leading, spacing: 3) {
                        Text("Sin especialistas activos por ahora")
                            .font(.subheadline)
                            .fontWeight(.semibold)
                        Text("Puedes dejar registrada tu solicitud de cita igualmente.")
                            .font(.caption)
                            .foregroundColor(.secondary)
                    }
                }
                .padding(16)
                .frame(maxWidth: .infinity, alignment: .leading)
                .background(Color.white)
                .cornerRadius(16)
                .overlay(RoundedRectangle(cornerRadius: 16).stroke(Color.black.opacity(0.06), lineWidth: 1))
            } else {
                VStack(spacing: 10) {
                    ForEach(apptVM.availableDoctors) { doc in
                        let isSelected = (selectedDoctor?.id == doc.id)
                        Button {
                            withAnimation(.spring(response: 0.28, dampingFraction: 0.8)) {
                                selectedDoctorId = doc.id
                                if specialties.contains(where: { $0.value.lowercased() == doc.specialty.lowercased() }) {
                                    specialty = doc.specialty
                                }
                            }
                        } label: {
                            HStack(spacing: 14) {
                                ZStack(alignment: .bottomTrailing) {
                                    Circle()
                                        .fill(isSelected ? brandTeal : brandTeal.opacity(0.12))
                                        .frame(width: 50, height: 50)
                                    Text(String(doc.name.prefix(1)).uppercased())
                                        .font(.system(size: 19, weight: .bold, design: .rounded))
                                        .foregroundColor(isSelected ? .white : brandTeal)
                                        .frame(width: 50, height: 50)
                                    
                                    Image(systemName: "checkmark.seal.fill")
                                        .font(.system(size: 15))
                                        .foregroundStyle(.white, AppTheme.riskLow)
                                }
                                
                                VStack(alignment: .leading, spacing: 4) {
                                    Text(doc.name)
                                        .font(.subheadline)
                                        .fontWeight(.bold)
                                        .foregroundColor(AppTheme.primaryDark)
                                    
                                    Text(doc.specialty)
                                        .font(.caption)
                                        .fontWeight(.medium)
                                        .foregroundColor(brandTeal)
                                    
                                    HStack(spacing: 10) {
                                        if let city = doc.city, !city.isEmpty {
                                            Label(city, systemImage: "mappin.and.ellipse")
                                        }
                                        if let mod = doc.modality, !mod.isEmpty {
                                            Label(mod.capitalized, systemImage: mod == "virtual" ? "video.fill" : "building.2.fill")
                                        }
                                    }
                                    .font(.caption2)
                                    .foregroundColor(.secondary)
                                }
                                
                                Spacer()
                                
                                Image(systemName: isSelected ? "checkmark.circle.fill" : "circle")
                                    .font(.system(size: 22))
                                    .foregroundColor(isSelected ? brandTeal : Color.gray.opacity(0.35))
                            }
                            .padding(14)
                            .background(Color.white)
                            .cornerRadius(16)
                            .overlay(
                                RoundedRectangle(cornerRadius: 16)
                                    .stroke(isSelected ? brandTeal : Color.black.opacity(0.07), lineWidth: isSelected ? 1.8 : 1)
                            )
                            .shadow(color: isSelected ? brandTeal.opacity(0.10) : .black.opacity(0.02), radius: 8, x: 0, y: 3)
                        }
                        .buttonStyle(.plain)
                    }
                }
            }
        }
    }
    
    // MARK: - 3. Sección de Fecha y Bloques de Hora
    
    private var dateAndTimeSection: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                sectionHeader(number: "3", title: "Fecha y Horario", subtitle: "Selecciona el día y bloque disponible")
                Spacer()
                Button {
                    withAnimation { useCustomCalendar.toggle() }
                } label: {
                    HStack(spacing: 4) {
                        Image(systemName: "calendar")
                        Text(useCustomCalendar ? "Días rápidos" : "Calendario")
                    }
                    .font(.caption)
                    .fontWeight(.semibold)
                    .foregroundColor(brandTeal)
                    .padding(.horizontal, 10)
                    .padding(.vertical, 6)
                    .background(brandTeal.opacity(0.10))
                    .clipShape(Capsule())
                }
                .buttonStyle(.plain)
            }
            
            if useCustomCalendar {
                DatePicker(
                    "Selecciona el día",
                    selection: $customCalendarDate,
                    in: Date()...,
                    displayedComponents: [.date]
                )
                .datePickerStyle(.graphical)
                .tint(brandTeal)
                .padding(12)
                .background(Color.white)
                .cornerRadius(16)
                .overlay(RoundedRectangle(cornerRadius: 16).stroke(Color.black.opacity(0.06), lineWidth: 1))
            } else {
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 10) {
                        ForEach(1...10, id: \.self) { offset in
                            let date = Calendar.current.date(byAdding: .day, value: offset, to: Date()) ?? Date()
                            let isSelected = !useCustomCalendar && selectedDayOffset == offset
                            dayCard(date: date, offset: offset, isSelected: isSelected) {
                                withAnimation(.easeInOut(duration: 0.18)) {
                                    selectedDayOffset = offset
                                }
                            }
                        }
                    }
                    .padding(.vertical, 2)
                }
            }
            
            // Bloques de horario (Mañana / Tarde)
            VStack(alignment: .leading, spacing: 12) {
                timeGroupView(label: "Mañana", icon: "sun.max.fill", slots: morningSlots)
                Divider()
                timeGroupView(label: "Tarde", icon: "sun.haze.fill", slots: afternoonSlots)
            }
            .padding(14)
            .background(Color.white)
            .cornerRadius(16)
            .overlay(RoundedRectangle(cornerRadius: 16).stroke(Color.black.opacity(0.06), lineWidth: 1))
        }
    }
    
    private func dayCard(date: Date, offset: Int, isSelected: Bool, action: @escaping () -> Void) -> some View {
        let dayNum = date.formatted(.dateTime.day())
        let weekday = offset == 1
            ? "Mañana"
            : date.formatted(.dateTime.weekday(.abbreviated).locale(Locale(identifier: "es_BO"))).capitalized
        let monthShort = date.formatted(.dateTime.month(.abbreviated).locale(Locale(identifier: "es_BO"))).capitalized
        
        return Button(action: action) {
            VStack(spacing: 4) {
                Text(weekday)
                    .font(.caption2)
                    .fontWeight(.semibold)
                    .foregroundColor(isSelected ? .white.opacity(0.85) : .secondary)
                
                Text(dayNum)
                    .font(.system(size: 20, weight: .bold, design: .rounded))
                    .foregroundColor(isSelected ? .white : AppTheme.primaryDark)
                
                Text(monthShort)
                    .font(.system(size: 10, weight: .medium))
                    .foregroundColor(isSelected ? .white.opacity(0.85) : .secondary)
            }
            .frame(width: 66, height: 78)
            .background(isSelected ? brandTeal : Color.white)
            .cornerRadius(15)
            .overlay(
                RoundedRectangle(cornerRadius: 15)
                    .stroke(isSelected ? brandTeal : Color.black.opacity(0.08), lineWidth: 1)
            )
            .shadow(color: isSelected ? brandTeal.opacity(0.20) : .clear, radius: 6, x: 0, y: 3)
        }
        .buttonStyle(.plain)
    }
    
    private func timeGroupView(label: String, icon: String, slots: [String]) -> some View {
        let cols = [
            GridItem(.flexible(), spacing: 8),
            GridItem(.flexible(), spacing: 8),
            GridItem(.flexible(), spacing: 8),
            GridItem(.flexible(), spacing: 8)
        ]
        
        return VStack(alignment: .leading, spacing: 8) {
            HStack(spacing: 6) {
                Image(systemName: icon)
                    .font(.caption)
                    .foregroundColor(brandTeal)
                Text(label)
                    .font(.caption)
                    .fontWeight(.bold)
                    .foregroundColor(.secondary)
            }
            
            LazyVGrid(columns: cols, spacing: 8) {
                ForEach(slots, id: \.self) { slot in
                    let isSelected = (selectedTimeSlot == slot)
                    Button {
                        withAnimation(.easeInOut(duration: 0.15)) {
                            selectedTimeSlot = slot
                        }
                    } label: {
                        Text(slot)
                            .font(.subheadline)
                            .fontWeight(isSelected ? .bold : .medium)
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 10)
                            .background(isSelected ? brandTeal : Color(red: 0.96, green: 0.98, blue: 0.99))
                            .foregroundColor(isSelected ? .white : AppTheme.primaryDark)
                            .cornerRadius(11)
                            .overlay(
                                RoundedRectangle(cornerRadius: 11)
                                    .stroke(isSelected ? brandTeal : Color.black.opacity(0.06), lineWidth: 1)
                            )
                    }
                    .buttonStyle(.plain)
                }
            }
        }
    }
    
    // MARK: - 4. Motivo de Consulta
    
    private var reasonSection: some View {
        VStack(alignment: .leading, spacing: 10) {
            sectionHeader(number: "4", title: "Motivo de Consulta", subtitle: "Opcional: elige una etiqueta rápida o detalla tus síntomas")
            
            ScrollView(.horizontal, showsIndicators: false) {
                HStack(spacing: 8) {
                    ForEach(quickReasons, id: \.self) { suggestion in
                        let active = (reason == suggestion)
                        Button {
                            reason = suggestion
                        } label: {
                            Text(suggestion)
                                .font(.caption)
                                .fontWeight(.medium)
                                .padding(.horizontal, 12)
                                .padding(.vertical, 7)
                                .background(active ? brandTeal.opacity(0.14) : Color.white)
                                .foregroundColor(active ? brandTeal : .secondary)
                                .clipShape(Capsule())
                                .overlay(
                                    Capsule()
                                        .stroke(active ? brandTeal.opacity(0.4) : Color.black.opacity(0.08), lineWidth: 1)
                                )
                        }
                        .buttonStyle(.plain)
                    }
                }
            }
            
            TextField("Describe brevemente el motivo de tu consulta...", text: $reason, axis: .vertical)
                .lineLimit(3...4)
                .font(.subheadline)
                .padding(14)
                .background(Color.white)
                .cornerRadius(14)
                .overlay(RoundedRectangle(cornerRadius: 14).stroke(Color.black.opacity(0.08), lineWidth: 1))
        }
    }
    
    // MARK: - Barra Inferior de Resumen y Confirmación
    
    private var bottomConfirmationBar: some View {
        let formattedDay = computedAppointmentDate.formatted(
            .dateTime.day().month(.abbreviated).locale(Locale(identifier: "es_BO"))
        )
        
        return VStack(spacing: 12) {
            HStack {
                VStack(alignment: .leading, spacing: 2) {
                    Text(selectedDoctor?.name ?? specialty)
                        .font(.subheadline)
                        .fontWeight(.bold)
                        .foregroundColor(AppTheme.primaryDark)
                        .lineLimit(1)
                    Text("\(formattedDay) · \(selectedTimeSlot) hrs")
                        .font(.caption)
                        .fontWeight(.semibold)
                        .foregroundColor(brandTeal)
                }
                Spacer()
                Text("30 min")
                    .font(.caption2)
                    .fontWeight(.bold)
                    .padding(.horizontal, 10)
                    .padding(.vertical, 5)
                    .background(brandTeal.opacity(0.10))
                    .foregroundColor(brandTeal)
                    .clipShape(Capsule())
            }
            
            Button {
                isSubmitting = true
                let doc = selectedDoctor
                let docName = doc?.name ?? "Especialista"
                let finalReason = reason.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty
                    ? "Consulta dermatológica"
                    : reason
                Task {
                    let ok = await apptVM.bookAppointment(
                        doctorId: doc?.id,
                        specialty: specialty,
                        doctorName: docName,
                        date: computedAppointmentDate,
                        reason: finalReason
                    )
                    await MainActor.run {
                        isSubmitting = false
                        if ok {
                            dismiss()
                        }
                    }
                }
            } label: {
                HStack(spacing: 8) {
                    if isSubmitting {
                        ProgressView().tint(.white)
                    } else {
                        Image(systemName: "calendar.badge.checkmark")
                        Text("Confirmar Cita Médica")
                            .fontWeight(.bold)
                    }
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 16)
                .background(brandTeal)
                .foregroundColor(.white)
                .cornerRadius(14)
                .shadow(color: brandTeal.opacity(0.24), radius: 10, x: 0, y: 4)
            }
            .disabled(isSubmitting)
        }
        .padding(.horizontal, 20)
        .padding(.top, 14)
        .padding(.bottom, 16)
        .background(
            Color.white
                .shadow(color: .black.opacity(0.06), radius: 12, x: 0, y: -4)
                .ignoresSafeArea(edges: .bottom)
        )
    }
    
    // MARK: - Encabezado numerado minimalista
    
    private func sectionHeader(number: String, title: String, subtitle: String) -> some View {
        HStack(spacing: 10) {
            Text(number)
                .font(.caption)
                .fontWeight(.heavy)
                .foregroundColor(.white)
                .frame(width: 24, height: 24)
                .background(brandTeal)
                .clipShape(Circle())
            
            VStack(alignment: .leading, spacing: 1) {
                Text(title)
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
                Text(subtitle)
                    .font(.caption2)
                    .foregroundColor(.secondary)
            }
        }
    }
}
