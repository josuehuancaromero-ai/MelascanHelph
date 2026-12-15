import SwiftUI

struct DoctorVerificationView: View {
    @EnvironmentObject var vm: AdminPortalViewModel
    
    @State private var selectedSegment = 0 // 0 = Pendientes, 1 = Autorizados, 2 = Rechazados
    @State private var doctorToReject: DoctorRequestItem? = nil
    @State private var doctorToApprove: DoctorRequestItem? = nil
    
    var displayedDoctors: [DoctorRequestItem] {
        switch selectedSegment {
        case 0: return vm.pendingDoctors
        case 1: return vm.approvedDoctors
        default: return vm.rejectedDoctors
        }
    }
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 16) {
                    // Descripción del módulo (igual que admin/doctors/pending.blade.php)
                    VStack(alignment: .leading, spacing: 6) {
                        Text("Verificación de especialistas")
                            .font(.headline)
                            .foregroundColor(AdminTheme.navyDark)
                        Text("Revisa la matrícula y los datos profesionales de cada solicitud antes de autorizar y habilitar la cuenta del médico.")
                            .font(.caption)
                            .foregroundColor(.secondary)
                    }
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(16)
                    .background(AdminTheme.cardBackground)
                    .cornerRadius(16)
                    .overlay(RoundedRectangle(cornerRadius: 16).stroke(AdminTheme.border, lineWidth: 1))
                    
                    // Aviso de resultado tras aprobar / rechazar
                    if let banner = vm.statusBanner {
                        HStack(spacing: 10) {
                            Image(systemName: vm.bannerIsError ? "exclamationmark.triangle.fill" : "checkmark.seal.fill")
                                .foregroundColor(vm.bannerIsError ? AdminTheme.rejectedRed : AdminTheme.approvedGreen)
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
                        .background((vm.bannerIsError ? AdminTheme.rejectedRed : AdminTheme.approvedGreen).opacity(0.12))
                        .cornerRadius(12)
                    }
                    
                    // Filtro de estado
                    Picker("Estado", selection: $selectedSegment) {
                        Text("Pendientes (\(vm.pendingDoctors.count))").tag(0)
                        Text("Autorizados (\(vm.approvedDoctors.count))").tag(1)
                        Text("Rechazados (\(vm.rejectedDoctors.count))").tag(2)
                    }
                    .pickerStyle(.segmented)
                    
                    // Lista de Solicitudes / Especialistas
                    if displayedDoctors.isEmpty {
                        emptyStateCard
                    } else {
                        ForEach(displayedDoctors) { doctor in
                            doctorRequestCard(doctor: doctor)
                        }
                    }
                }
                .padding()
            }
            .background(AdminTheme.background)
            .navigationTitle("Solicitudes Médicos")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .primaryAction) {
                    Button {
                        Task { await vm.refreshOverview() }
                    } label: {
                        Label("Actualizar", systemImage: "arrow.clockwise")
                    }
                }
            }
            .refreshable {
                await vm.refreshOverview()
            }
            // Confirmación de Autorización
            .alert("Autorizar Cuenta de Especialista", isPresented: Binding(
                get: { doctorToApprove != nil },
                set: { if !$0 { doctorToApprove = nil } }
            )) {
                Button("Cancelar", role: .cancel) { doctorToApprove = nil }
                Button("Sí, Autorizar Cuenta") {
                    if let doc = doctorToApprove {
                        doctorToApprove = nil
                        Task { await vm.approveDoctor(doc) }
                    }
                }
            } message: {
                if let doc = doctorToApprove {
                    Text("¿Autorizas a \(doc.name) (Matrícula: \(doc.medicalLicenseNumber)) para habilitar su cuenta profesional en Melascan Médico y recibir citas de pacientes?")
                }
            }
            // Confirmación de Rechazo (igual a pending.blade.php)
            .alert("¿Rechazar solicitud?", isPresented: Binding(
                get: { doctorToReject != nil },
                set: { if !$0 { doctorToReject = nil } }
            )) {
                Button("Cancelar", role: .cancel) { doctorToReject = nil }
                Button("Rechazar", role: .destructive) {
                    if let doc = doctorToReject {
                        doctorToReject = nil
                        Task { await vm.rejectDoctor(doc) }
                    }
                }
            } message: {
                if let doc = doctorToReject {
                    Text("¿Rechazar la solicitud de acceso profesional de \(doc.name)? El usuario no podrá ingresar al portal médico.")
                }
            }
        }
    }
    
    // MARK: - Subviews
    
    private var emptyStateCard: some View {
        VStack(spacing: 12) {
            Image(systemName: selectedSegment == 0 ? "checkmark.shield.fill" : "person.crop.circle.badge.questionmark")
                .font(.system(size: 42))
                .foregroundColor(selectedSegment == 0 ? AdminTheme.approvedGreen : .secondary)
            
            Text(
                selectedSegment == 0
                ? "No hay solicitudes de especialistas pendientes."
                : selectedSegment == 1
                    ? "Aún no hay especialistas autorizados."
                    : "No hay solicitudes rechazadas."
            )
            .font(.subheadline)
            .fontWeight(.semibold)
            .foregroundColor(.secondary)
            .multilineTextAlignment(.center)
        }
        .frame(maxWidth: .infinity)
        .padding(.vertical, 44)
        .padding(.horizontal)
        .background(AdminTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(AdminTheme.border, lineWidth: 1))
    }
    
    private func doctorRequestCard(doctor: DoctorRequestItem) -> some View {
        let color = AdminTheme.statusColor(for: doctor.status)
        return VStack(alignment: .leading, spacing: 14) {
            // Cabecera: Nombre y Chip de Estado
            HStack(alignment: .top) {
                VStack(alignment: .leading, spacing: 3) {
                    Text(doctor.name)
                        .font(.headline)
                        .fontWeight(.bold)
                        .foregroundColor(AdminTheme.navyDark)
                    Text(doctor.email)
                        .font(.caption)
                        .foregroundColor(.secondary)
                }
                Spacer()
                Text(AdminTheme.statusLabel(for: doctor.status))
                    .font(.caption2)
                    .fontWeight(.bold)
                    .padding(.horizontal, 10)
                    .padding(.vertical, 4)
                    .background(color.opacity(0.14))
                    .foregroundColor(color)
                    .clipShape(Capsule())
            }
            
            Divider()
            
            // Detalles Profesionales
            VStack(spacing: 8) {
                detailRow(icon: "stethoscope", label: "Especialidad", value: doctor.professionalSpecialty)
                detailRow(icon: "person.text.rectangle.fill", label: "Matrícula profesional", value: doctor.medicalLicenseNumber)
                if let phone = doctor.professionalPhone, !phone.isEmpty {
                    detailRow(icon: "phone.fill", label: "Teléfono", value: phone)
                }
                detailRow(icon: "clock.fill", label: "Solicitud recibida", value: doctor.requestedAt)
            }
            
            Divider()
            
            // Botones de Acción según Estado
            if doctor.status == "pending" {
                HStack(spacing: 10) {
                    Button {
                        doctorToApprove = doctor
                    } label: {
                        HStack(spacing: 6) {
                            Image(systemName: "checkmark.seal.fill")
                            Text("Autorizar Cuenta")
                                .fontWeight(.bold)
                        }
                        .font(.subheadline)
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 12)
                        .background(AdminTheme.approvedGreen)
                        .foregroundColor(.white)
                        .cornerRadius(12)
                    }
                    
                    Button {
                        doctorToReject = doctor
                    } label: {
                        HStack(spacing: 6) {
                            Image(systemName: "xmark.circle.fill")
                            Text("Rechazar")
                                .fontWeight(.bold)
                        }
                        .font(.subheadline)
                        .padding(.horizontal, 16)
                        .padding(.vertical, 12)
                        .background(AdminTheme.rejectedRed.opacity(0.12))
                        .foregroundColor(AdminTheme.rejectedRed)
                        .cornerRadius(12)
                    }
                }
            } else if doctor.status == "approved" {
                HStack {
                    Label("Acceso habilitado en Melascan Médico", systemImage: "checkmark.circle.fill")
                        .font(.caption)
                        .fontWeight(.semibold)
                        .foregroundColor(AdminTheme.approvedGreen)
                    Spacer()
                    Button("Revocar") {
                        Task { await vm.moveToPending(doctor) }
                    }
                    .font(.caption)
                    .fontWeight(.bold)
                    .foregroundColor(.orange)
                }
            } else {
                HStack {
                    Label("Solicitud rechazada", systemImage: "nosign")
                        .font(.caption)
                        .foregroundColor(AdminTheme.rejectedRed)
                    Spacer()
                    Button("Reconsiderar y Autorizar") {
                        doctorToApprove = doctor
                    }
                    .font(.caption)
                    .fontWeight(.bold)
                    .padding(.horizontal, 12)
                    .padding(.vertical, 7)
                    .background(AdminTheme.primaryLight)
                    .foregroundColor(AdminTheme.primary)
                    .cornerRadius(8)
                }
            }
        }
        .padding(16)
        .background(AdminTheme.cardBackground)
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(doctor.status == "pending" ? AdminTheme.pendingAmber.opacity(0.45) : AdminTheme.border, lineWidth: doctor.status == "pending" ? 1.5 : 1)
        )
        .shadow(color: .black.opacity(0.03), radius: 6, x: 0, y: 2)
    }
    
    private func detailRow(icon: String, label: String, value: String) -> some View {
        HStack(spacing: 8) {
            Image(systemName: icon)
                .font(.caption)
                .foregroundColor(AdminTheme.primary)
                .frame(width: 18)
            Text(label)
                .font(.caption)
                .foregroundColor(.secondary)
            Spacer()
            Text(value)
                .font(.caption)
                .fontWeight(.bold)
                .foregroundColor(AdminTheme.navyDark)
        }
    }
}
