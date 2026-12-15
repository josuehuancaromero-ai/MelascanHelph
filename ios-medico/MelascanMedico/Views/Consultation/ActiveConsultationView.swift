import SwiftUI

struct ActiveConsultationView: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
    
    // Signos vitales editables
    @State private var tempStr = "36.5"
    @State private var hrStr = "74"
    @State private var rrStr = "16"
    @State private var pesoStr = "70.0"
    @State private var tallaStr = "170.0"
    @State private var dolorStr = "1"
    
    // Anamnesis y diagnóstico
    @State private var consult = ConsultationData()
    
    // Modales de Documentos Clínicos (+ Receta, + Laboratorio/Imágenes, + Certificado)
    @State private var activeDocForm: String? = nil // "prescription", "order", "certificate"
    
    // Campos Receta
    @State private var rxMedicamento = ""
    @State private var rxConcentracion = ""
    @State private var rxDosis = ""
    @State private var rxVia = "Oral"
    @State private var rxFrecuencia = ""
    @State private var rxDuracion = ""
    
    // Campos Orden Lab/Imagen
    @State private var ordTipo = "Laboratorio"
    @State private var ordNombre = ""
    @State private var ordIndicacion = ""
    
    // Campos Certificado
    @State private var certTipo = "Reposo"
    @State private var certDesde = "2026-11-30"
    @State private var certDias = "3"
    @State private var certObs = ""
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    if let appt = vm.activeAppointment {
                        // Encabezado del Paciente en Consulta
                        patientHeaderCard(appt: appt)
                        
                        // 1. Signos Vitales de Triaje
                        vitalsSection(appt: appt)
                        
                        // 2. Anamnesis y Diagnóstico (con CIE-10 oficial)
                        anamnesisSection(appt: appt)
                        
                        // 3. Rutina y Próxima Cita de Control
                        routineSection
                        
                        // 4. Emisión de Documentos Clínicos (+ Receta, + Laboratorio, + Certificado)
                        clinicalDocumentsSection(appt: appt)
                        
                        // 5. Botones Guardar / Finalizar Consulta
                        finalizeButtonsSection(appt: appt)
                    } else {
                        emptyConsultationCard
                    }
                }
                .padding()
            }
            .background(DoctorTheme.background)
            .navigationTitle("Consulta Médica")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    DoctorAvatarButton()
                }
            }
            .onAppear {
                loadActiveAppointmentFields()
            }
            .onChange(of: vm.activeAppointment?.id) { _, _ in
                loadActiveAppointmentFields()
            }
        }
    }
    
    // MARK: - Vista vacía cuando no se ha llamado a un paciente
    
    private var emptyConsultationCard: some View {
        VStack(spacing: 14) {
            ZStack {
                Circle()
                    .fill(DoctorTheme.primaryLight)
                    .frame(width: 74, height: 74)
                Image(systemName: "stethoscope")
                    .font(.system(size: 34))
                    .foregroundColor(DoctorTheme.primary)
            }
            
            Text("Sin consulta activa seleccionada")
                .font(.headline)
                .foregroundColor(DoctorTheme.ink)
            
            Text("Llama a un paciente o selecciónalo desde la cola en el Dashboard para abrir su ficha clínica.")
                .font(.subheadline)
                .foregroundColor(.secondary)
                .multilineTextAlignment(.center)
                .padding(.horizontal)
            
            HStack(spacing: 12) {
                Button {
                    vm.callNextPatient()
                } label: {
                    Label("Llamar siguiente", systemImage: "megaphone.fill")
                        .font(.subheadline)
                        .fontWeight(.bold)
                        .padding(.horizontal, 16)
                        .padding(.vertical, 11)
                        .background(DoctorTheme.headerGradient)
                        .foregroundColor(.white)
                        .cornerRadius(12)
                }
                
                Button {
                    vm.selectedTab = 0
                } label: {
                    Text("Ir a la Cola")
                        .font(.subheadline)
                        .fontWeight(.semibold)
                        .padding(.horizontal, 16)
                        .padding(.vertical, 11)
                        .background(DoctorTheme.primaryLight)
                        .foregroundColor(DoctorTheme.primary)
                        .cornerRadius(12)
                }
            }
            .padding(.top, 4)
        }
        .padding(32)
        .frame(maxWidth: .infinity)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(20)
        .overlay(RoundedRectangle(cornerRadius: 20).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - Encabezado del Paciente
    
    private func patientHeaderCard(appt: DoctorAppointment) -> some View {
        HStack(alignment: .top) {
            VStack(alignment: .leading, spacing: 6) {
                Text(DoctorTheme.displayStatus(appt.status))
                    .font(.caption2)
                    .fontWeight(.bold)
                    .padding(.horizontal, 10)
                    .padding(.vertical, 4)
                    .background(Color.white.opacity(0.2))
                    .foregroundColor(.white)
                    .clipShape(Capsule())
                
                Text(appt.patientName)
                    .font(.title2)
                    .fontWeight(.heavy)
                    .foregroundColor(.white)
                
                Text("\(appt.specialty) · \(appt.startsAt) · Doc: \(appt.patientDocument)")
                    .font(.caption)
                    .foregroundColor(.white.opacity(0.88))
            }
            Spacer()
            Button {
                vm.selectedTab = 0
            } label: {
                Text("Volver")
                    .font(.caption)
                    .fontWeight(.bold)
                    .padding(.horizontal, 12)
                    .padding(.vertical, 7)
                    .background(Color.white)
                    .foregroundColor(DoctorTheme.ink)
                    .cornerRadius(10)
            }
        }
        .padding(18)
        .background(DoctorTheme.headerGradient)
        .cornerRadius(18)
    }
    
    // MARK: - 1. Signos Vitales de Triaje
    
    private func vitalsSection(appt: DoctorAppointment) -> some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack {
                Image(systemName: "waveform.path.ecg")
                    .foregroundColor(DoctorTheme.primary)
                Text("Signos vitales de triaje")
                    .font(.headline)
                    .foregroundColor(DoctorTheme.ink)
                Text("(puedes corregirlos)")
                    .font(.caption)
                    .foregroundColor(.secondary)
            }
            
            let cols = [GridItem(.flexible(), spacing: 10), GridItem(.flexible(), spacing: 10), GridItem(.flexible(), spacing: 10)]
            LazyVGrid(columns: cols, spacing: 10) {
                vitalInputBox(label: "Temp °C", icon: "thermometer.medium", text: $tempStr)
                vitalInputBox(label: "Pulso / min", icon: "heart.fill", text: $hrStr)
                vitalInputBox(label: "Resp / min", icon: "lungs.fill", text: $rrStr)
                vitalInputBox(label: "Peso kg", icon: "scalemass.fill", text: $pesoStr)
                vitalInputBox(label: "Talla cm", icon: "ruler.fill", text: $tallaStr)
                vitalInputBox(label: "Dolor 0–10", icon: "bandage.fill", text: $dolorStr)
            }
            
            Button {
                let vitals = TriageVitals(
                    pesoKg: Double(pesoStr),
                    alturaCm: Double(tallaStr),
                    temperaturaC: Double(tempStr),
                    frecuenciaCardiaca: Int(hrStr),
                    frecuenciaRespiratoria: Int(rrStr),
                    dolorEscala: Int(dolorStr)
                )
                vm.saveTriageVitals(appointmentId: appt.id, vitals: vitals)
            } label: {
                Label("Guardar signos corregidos", systemImage: "checkmark.circle")
                    .font(.caption)
                    .fontWeight(.bold)
                    .padding(.horizontal, 14)
                    .padding(.vertical, 8)
                    .background(DoctorTheme.primaryLight)
                    .foregroundColor(DoctorTheme.primary)
                    .cornerRadius(10)
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    private func vitalInputBox(label: String, icon: String, text: Binding<String>) -> some View {
        VStack(alignment: .leading, spacing: 4) {
            HStack(spacing: 4) {
                Image(systemName: icon)
                    .font(.caption2)
                    .foregroundColor(DoctorTheme.primary)
                Text(label)
                    .font(.caption2)
                    .foregroundColor(.secondary)
            }
            TextField("—", text: text)
                .keyboardType(.decimalPad)
                .font(.subheadline)
                .fontWeight(.bold)
                .padding(8)
                .background(DoctorTheme.background)
                .cornerRadius(8)
                .overlay(RoundedRectangle(cornerRadius: 8).stroke(DoctorTheme.lineBorder, lineWidth: 1))
        }
    }
    
    // MARK: - 2. Anamnesis y Diagnóstico
    
    private func anamnesisSection(appt: DoctorAppointment) -> some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                Image(systemName: "doc.text.fill")
                    .foregroundColor(DoctorTheme.primary)
                Text("Anamnesis y diagnóstico")
                    .font(.headline)
                    .foregroundColor(DoctorTheme.ink)
            }
            
            labeledTextEditor(label: "Motivo de consulta", text: $consult.motivo)
            labeledTextEditor(label: "Evolución y síntomas", text: $consult.historiaEnfermedad)
            labeledTextEditor(label: "Evaluación médica *", text: $consult.evaluacion)
            
            // Selector rápido de sugerencias CIE-10 dermatológicas
            VStack(alignment: .leading, spacing: 6) {
                HStack {
                    Text("Catálogo CIE-10 Dermatológico")
                        .font(.caption)
                        .fontWeight(.semibold)
                        .foregroundColor(.secondary)
                    Spacer()
                    Menu("Elegir sugerencia CIE-10") {
                        ForEach(CIE10Catalog.suggestions) { item in
                            Button("\(item.code) — \(item.name)") {
                                consult.diagnosticoCie10 = item.code
                                consult.diagnosticoTexto = item.name
                            }
                        }
                    }
                    .font(.caption)
                    .foregroundColor(DoctorTheme.primary)
                }
                
                HStack(spacing: 10) {
                    VStack(alignment: .leading, spacing: 4) {
                        Text("CIE-10 principal")
                            .font(.caption2)
                            .foregroundColor(.secondary)
                        TextField("Ej. C43.9", text: $consult.diagnosticoCie10)
                            .padding(10)
                            .background(Color(UIColor.tertiarySystemFill))
                            .cornerRadius(10)
                    }
                    .frame(width: 110)
                    
                    VStack(alignment: .leading, spacing: 4) {
                        Text("Diagnóstico principal *")
                            .font(.caption2)
                            .foregroundColor(.secondary)
                        TextField("Diagnóstico clínico", text: $consult.diagnosticoTexto)
                            .padding(10)
                            .background(Color(UIColor.tertiarySystemFill))
                            .cornerRadius(10)
                    }
                }
            }
            
            HStack(spacing: 10) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("CIE-10 secundario")
                        .font(.caption2)
                        .foregroundColor(.secondary)
                    TextField("Opcional", text: $consult.diagnosticoSecundarioCie10)
                        .padding(10)
                        .background(Color(UIColor.tertiarySystemFill))
                        .cornerRadius(10)
                }
                .frame(width: 110)
                
                VStack(alignment: .leading, spacing: 4) {
                    Text("Diagnóstico secundario")
                        .font(.caption2)
                        .foregroundColor(.secondary)
                    TextField("Opcional", text: $consult.diagnosticoSecundarioTexto)
                        .padding(10)
                        .background(Color(UIColor.tertiarySystemFill))
                        .cornerRadius(10)
                }
            }
            
            labeledTextEditor(label: "Plan de tratamiento", text: $consult.plan)
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - 3. Rutina y Próxima Cita de Control
    
    private var routineSection: some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack {
                Image(systemName: "calendar.badge.checkmark")
                    .foregroundColor(DoctorTheme.accentTeal)
                Text("Rutina y próxima cita de control")
                    .font(.headline)
                    .foregroundColor(DoctorTheme.ink)
            }
            
            VStack(alignment: .leading, spacing: 4) {
                Text("Tratamiento / producto")
                    .font(.caption)
                    .foregroundColor(.secondary)
                TextField("Nombre indicado por el especialista", text: $consult.treatmentName)
                    .padding(10)
                    .background(Color(UIColor.tertiarySystemFill))
                    .cornerRadius(10)
            }
            
            VStack(alignment: .leading, spacing: 4) {
                Text("Instrucciones para el paciente")
                    .font(.caption)
                    .foregroundColor(.secondary)
                TextField("Dosis y forma de aplicación", text: $consult.treatmentInstructions)
                    .padding(10)
                    .background(Color(UIColor.tertiarySystemFill))
                    .cornerRadius(10)
            }
            
            HStack(spacing: 10) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("Inicio de rutina")
                        .font(.caption2)
                        .foregroundColor(.secondary)
                    TextField("YYYY-MM-DD", text: $consult.treatmentStartsOn)
                        .padding(10)
                        .background(Color(UIColor.tertiarySystemFill))
                        .cornerRadius(10)
                }
                
                VStack(alignment: .leading, spacing: 4) {
                    Text("Fecha de control")
                        .font(.caption2)
                        .foregroundColor(.secondary)
                    TextField("YYYY-MM-DD", text: $consult.followUpOn)
                        .padding(10)
                        .background(Color(UIColor.tertiarySystemFill))
                        .cornerRadius(10)
                }
            }
            
            Toggle("Recordatorio de mañana (AM)", isOn: $consult.routineAm)
                .font(.caption)
                .tint(DoctorTheme.primary)
            
            Toggle("Recordatorio de noche (PM)", isOn: $consult.routinePm)
                .font(.caption)
                .tint(DoctorTheme.primary)
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    // MARK: - 4. Emisión de Documentos Clínicos (+ Receta, + Laboratorio, + Certificado)
    
    private func clinicalDocumentsSection(appt: DoctorAppointment) -> some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("Emisión de Documentos Clínicos")
                .font(.headline)
                .foregroundColor(DoctorTheme.ink)
            
            HStack(spacing: 8) {
                docActionButton(title: "+ Receta", key: "prescription")
                docActionButton(title: "+ Laboratorio / img", key: "order")
                docActionButton(title: "+ Certificado", key: "certificate")
            }
            
            if activeDocForm == "prescription" {
                VStack(alignment: .leading, spacing: 10) {
                    Text("Prescripción médica")
                        .font(.subheadline)
                        .fontWeight(.bold)
                    TextField("Fármaco *", text: $rxMedicamento)
                        .padding(10).background(DoctorTheme.background).cornerRadius(8)
                    TextField("Concentración / presentación", text: $rxConcentracion)
                        .padding(10).background(DoctorTheme.background).cornerRadius(8)
                    HStack(spacing: 8) {
                        TextField("Dosis *", text: $rxDosis)
                            .padding(10).background(DoctorTheme.background).cornerRadius(8)
                        TextField("Vía (Oral/Tópica)", text: $rxVia)
                            .padding(10).background(DoctorTheme.background).cornerRadius(8)
                    }
                    HStack(spacing: 8) {
                        TextField("Frecuencia *", text: $rxFrecuencia)
                            .padding(10).background(DoctorTheme.background).cornerRadius(8)
                        TextField("Duración *", text: $rxDuracion)
                            .padding(10).background(DoctorTheme.background).cornerRadius(8)
                    }
                    Button("Emitir receta") {
                        guard !rxMedicamento.isEmpty else { return }
                        vm.addPrescription(
                            appointmentId: appt.id,
                            medicamento: rxMedicamento,
                            concentracion: rxConcentracion,
                            dosis: rxDosis.isEmpty ? "1 aplicación" : rxDosis,
                            via: rxVia,
                            frecuencia: rxFrecuencia.isEmpty ? "Cada 12 horas" : rxFrecuencia,
                            duracion: rxDuracion.isEmpty ? "14 días" : rxDuracion
                        )
                        rxMedicamento = ""; rxConcentracion = ""; rxDosis = ""; rxFrecuencia = ""; rxDuracion = ""
                        activeDocForm = nil
                    }
                    .font(.caption).fontWeight(.bold)
                    .padding(.horizontal, 14).padding(.vertical, 8)
                    .background(DoctorTheme.primary).foregroundColor(.white).cornerRadius(8)
                }
                .padding(12)
                .background(DoctorTheme.primaryLight.opacity(0.6))
                .cornerRadius(12)
            } else if activeDocForm == "order" {
                VStack(alignment: .leading, spacing: 10) {
                    Text("Estudio complementario")
                        .font(.subheadline)
                        .fontWeight(.bold)
                    Picker("Tipo", selection: $ordTipo) {
                        Text("Laboratorio").tag("Laboratorio")
                        Text("Imagen").tag("Imagen")
                    }
                    .pickerStyle(.segmented)
                    TextField("Análisis / estudio (Hemograma, biopsia, dermatoscopía…)", text: $ordNombre)
                        .padding(10).background(DoctorTheme.background).cornerRadius(8)
                    TextField("Indicación clínica", text: $ordIndicacion)
                        .padding(10).background(DoctorTheme.background).cornerRadius(8)
                    Button("Emitir orden") {
                        guard !ordNombre.isEmpty else { return }
                        vm.addLabOrder(appointmentId: appt.id, tipo: ordTipo, nombre: ordNombre, indicacion: ordIndicacion)
                        ordNombre = ""; ordIndicacion = ""
                        activeDocForm = nil
                    }
                    .font(.caption).fontWeight(.bold)
                    .padding(.horizontal, 14).padding(.vertical, 8)
                    .background(DoctorTheme.primary).foregroundColor(.white).cornerRadius(8)
                }
                .padding(12)
                .background(DoctorTheme.primaryLight.opacity(0.6))
                .cornerRadius(12)
            } else if activeDocForm == "certificate" {
                VStack(alignment: .leading, spacing: 10) {
                    Text("Certificado / reposo")
                        .font(.subheadline)
                        .fontWeight(.bold)
                    HStack(spacing: 8) {
                        TextField("Tipo (Reposo)", text: $certTipo)
                            .padding(10).background(DoctorTheme.background).cornerRadius(8)
                        TextField("Días autorizados", text: $certDias)
                            .keyboardType(.numberPad)
                            .padding(10).background(DoctorTheme.background).cornerRadius(8)
                    }
                    TextField("Desde (YYYY-MM-DD)", text: $certDesde)
                        .padding(10).background(DoctorTheme.background).cornerRadius(8)
                    TextField("Observaciones clínicas", text: $certObs)
                        .padding(10).background(DoctorTheme.background).cornerRadius(8)
                    Button("Emitir certificado PDF") {
                        vm.addCertificate(
                            appointmentId: appt.id,
                            tipo: certTipo,
                            desde: certDesde,
                            dias: Int(certDias) ?? 1,
                            observaciones: certObs
                        )
                        certObs = ""
                        activeDocForm = nil
                    }
                    .font(.caption).fontWeight(.bold)
                    .padding(.horizontal, 14).padding(.vertical, 8)
                    .background(DoctorTheme.primary).foregroundColor(.white).cornerRadius(8)
                }
                .padding(12)
                .background(DoctorTheme.primaryLight.opacity(0.6))
                .cornerRadius(12)
            }
            
            // Resumen de documentos emitidos en esta consulta
            if let rxs = appt.prescriptions, !rxs.isEmpty {
                ForEach(rxs) { rx in
                    Label("Receta: \(rx.medicamento) · \(rx.dosis) (\(rx.frecuencia) por \(rx.duracion))", systemImage: "pills.fill")
                        .font(.caption)
                        .foregroundColor(DoctorTheme.primary)
                }
            }
            if let ords = appt.orders, !ords.isEmpty {
                ForEach(ords) { ord in
                    Label("Orden \(ord.tipo): \(ord.items.joined(separator: ", "))", systemImage: "flask.fill")
                        .font(.caption)
                        .foregroundColor(DoctorTheme.accentTeal)
                }
            }
            if let cert = appt.certificate {
                Label("Certificado \(cert.numero) (\(cert.tipo) · \(cert.diasAutorizados ?? 1) días)", systemImage: "doc.badge.checkmark")
                    .font(.caption)
                    .foregroundColor(DoctorTheme.statusFinished)
            }
        }
        .padding(16)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    private func docActionButton(title: String, key: String) -> some View {
        Button {
            withAnimation {
                activeDocForm = (activeDocForm == key) ? nil : key
            }
        } label: {
            Text(title)
                .font(.caption)
                .fontWeight(.bold)
                .padding(.horizontal, 10)
                .padding(.vertical, 8)
                .background(activeDocForm == key ? DoctorTheme.primary : DoctorTheme.primaryLight)
                .foregroundColor(activeDocForm == key ? .white : DoctorTheme.primary)
                .cornerRadius(8)
        }
    }
    
    // MARK: - 5. Botones Guardar / Finalizar Consulta
    
    private func finalizeButtonsSection(appt: DoctorAppointment) -> some View {
        HStack(spacing: 12) {
            Button {
                vm.saveConsultation(appointmentId: appt.id, data: consult, finalize: false)
            } label: {
                Text("Guardar evaluación")
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 15)
                    .background(DoctorTheme.primaryLight)
                    .foregroundColor(DoctorTheme.primary)
                    .cornerRadius(14)
            }
            
            Button {
                if consult.evaluacion.trimmingCharacters(in: .whitespaces).isEmpty {
                    consult.evaluacion = "Evaluación clínica dermatológica completada."
                }
                if consult.diagnosticoTexto.trimmingCharacters(in: .whitespaces).isEmpty {
                    consult.diagnosticoTexto = "Nevus melanocítico bajo observación"
                }
                vm.saveConsultation(appointmentId: appt.id, data: consult, finalize: true)
            } label: {
                Text("Guardar y finalizar")
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 15)
                    .background(DoctorTheme.headerGradient)
                    .foregroundColor(.white)
                    .cornerRadius(14)
            }
        }
    }
    
    private func labeledTextEditor(label: String, text: Binding<String>) -> some View {
        VStack(alignment: .leading, spacing: 4) {
            Text(label)
                .font(.caption)
                .foregroundColor(.secondary)
            TextField(label, text: text, axis: .vertical)
                .lineLimit(2...4)
                .padding(10)
                .background(Color(UIColor.tertiarySystemFill))
                .cornerRadius(10)
        }
    }
    
    private func loadActiveAppointmentFields() {
        guard let appt = vm.activeAppointment else { return }
        if let t = appt.triage {
            tempStr = t.temperaturaC.map { String(format: "%.1f", $0) } ?? "36.5"
            hrStr = t.frecuenciaCardiaca.map { "\($0)" } ?? "74"
            rrStr = t.frecuenciaRespiratoria.map { "\($0)" } ?? "16"
            pesoStr = t.pesoKg.map { String(format: "%.1f", $0) } ?? "70.0"
            tallaStr = t.alturaCm.map { String(format: "%.1f", $0) } ?? "170.0"
            dolorStr = t.dolorEscala.map { "\($0)" } ?? "0"
        }
        if let c = appt.consultation {
            consult = c
        } else {
            consult = ConsultationData(
                id: appt.id,
                motivo: appt.reason ?? "Evaluación dermatológica",
                diagnosticoCie10: "D22.9",
                diagnosticoTexto: "Nevus melanocítico común"
            )
        }
    }
}
