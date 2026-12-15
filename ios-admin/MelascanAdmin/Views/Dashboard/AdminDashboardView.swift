import SwiftUI

struct AdminDashboardView: View {
    @EnvironmentObject var vm: AdminPortalViewModel
    @ObservedObject var api = AdminAPIService.shared
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // Encabezado del Administrador
                    adminHeaderCard
                    
                    // Notificación de acción (ej. cuenta aprobada / rechazada)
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
                        .padding(14)
                        .background((vm.bannerIsError ? AdminTheme.rejectedRed : AdminTheme.approvedGreen).opacity(0.12))
                        .cornerRadius(14)
                    }
                    
                    // Aviso oficial de admin/dashboard.blade.php + Acceso directo a verificación
                    verificationActionCard
                    
                    // Métricas Generales de la Plataforma
                    statsGridSection
                    
                    // Vista rápida de solicitudes pendientes por autorizar
                    if !vm.pendingDoctors.isEmpty {
                        pendingPreviewSection
                    }
                }
                .padding()
            }
            .background(AdminTheme.background)
            .navigationTitle("Panel Administrativo")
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
        }
    }
    
    // MARK: - Subviews
    
    private var adminHeaderCard: some View {
        HStack(spacing: 14) {
            ZStack {
                Circle()
                    .fill(Color.white.opacity(0.18))
                    .frame(width: 56, height: 56)
                Image(systemName: "shield.checkered")
                    .font(.system(size: 28))
                    .foregroundColor(.white)
            }
            
            VStack(alignment: .leading, spacing: 3) {
                Text("MELASCAN · ADMINISTRACIÓN")
                    .font(.caption2)
                    .fontWeight(.bold)
                    .tracking(1.1)
                    .foregroundColor(.white.opacity(0.78))
                Text(vm.currentAdmin?.name ?? "Administrador")
                    .font(.title3)
                    .fontWeight(.heavy)
                    .foregroundColor(.white)
                HStack(spacing: 6) {
                    Circle()
                        .fill(api.isBackendOnline ? AdminTheme.approvedGreen : AdminTheme.pendingAmber)
                        .frame(width: 7, height: 7)
                    Text(api.isBackendOnline ? "Conectado a Base de Datos central" : "Modo local (inicia servidor para sincronizar)")
                        .font(.caption2)
                        .foregroundColor(.white.opacity(0.85))
                }
            }
            Spacer()
        }
        .padding(18)
        .background(AdminTheme.headerGradient)
        .cornerRadius(20)
        .shadow(color: AdminTheme.navyDark.opacity(0.25), radius: 10, x: 0, y: 5)
    }
    
    private var verificationActionCard: some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack(spacing: 10) {
                Image(systemName: vm.pendingDoctors.isEmpty ? "checkmark.shield.fill" : "bell.badge.fill")
                    .font(.title2)
                    .foregroundColor(vm.pendingDoctors.isEmpty ? AdminTheme.approvedGreen : AdminTheme.pendingAmber)
                
                VStack(alignment: .leading, spacing: 2) {
                    Text("Autorización de Especialistas")
                        .font(.headline)
                        .foregroundColor(AdminTheme.navyDark)
                    Text(
                        vm.pendingDoctors.isEmpty
                        ? "No hay solicitudes pendientes de revisión en este momento."
                        : "Tienes \(vm.pendingDoctors.count) solicitud(es) de médico esperando tu autorización para crear su cuenta."
                    )
                    .font(.caption)
                    .foregroundColor(.secondary)
                }
            }
            
            Button {
                vm.selectedTab = 1
            } label: {
                HStack {
                    Image(systemName: "person.badge.key.fill")
                    Text("Verificar especialistas pendientes")
                        .fontWeight(.bold)
                    Spacer()
                    if !vm.pendingDoctors.isEmpty {
                        Text("\(vm.pendingDoctors.count)")
                            .font(.caption)
                            .fontWeight(.heavy)
                            .padding(.horizontal, 8)
                            .padding(.vertical, 3)
                            .background(Color.white)
                            .foregroundColor(AdminTheme.navyDark)
                            .clipShape(Capsule())
                    }
                    Image(systemName: "chevron.right")
                        .font(.caption)
                }
                .padding(.horizontal, 16)
                .padding(.vertical, 13)
                .background(AdminTheme.headerGradient)
                .foregroundColor(.white)
                .cornerRadius(12)
            }
        }
        .padding(18)
        .background(AdminTheme.cardBackground)
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(vm.pendingDoctors.isEmpty ? AdminTheme.border : AdminTheme.pendingAmber.opacity(0.5), lineWidth: 1.5)
        )
    }
    
    private var statsGridSection: some View {
        let cols = [GridItem(.flexible(), spacing: 12), GridItem(.flexible(), spacing: 12)]
        return LazyVGrid(columns: cols, spacing: 12) {
            statCard(
                title: "Solicitudes pendientes",
                value: "\(vm.stats.pendingDoctors)",
                subtitle: "Esperando autorización",
                icon: "clock.badge.exclamationmark.fill",
                color: AdminTheme.pendingAmber
            )
            
            statCard(
                title: "Médicos autorizados",
                value: "\(vm.stats.approvedDoctors)",
                subtitle: "Cuentas activas",
                icon: "stethoscope",
                color: AdminTheme.approvedGreen
            )
            
            statCard(
                title: "Pacientes registrados",
                value: "\(vm.stats.totalPatients)",
                subtitle: "App y Web",
                icon: "person.2.fill",
                color: AdminTheme.primary
            )
            
            statCard(
                title: "Actividad clínica",
                value: "\(vm.stats.totalEvaluations) / \(vm.stats.totalAppointments)",
                subtitle: "Evaluaciones / Citas",
                icon: "waveform.path.ecg",
                color: AdminTheme.slateBlue
            )
        }
    }
    
    private func statCard(title: String, value: String, subtitle: String, icon: String, color: Color) -> some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack {
                Text(title)
                    .font(.caption)
                    .fontWeight(.semibold)
                    .foregroundColor(.secondary)
                    .lineLimit(1)
                Spacer()
                Image(systemName: icon)
                    .foregroundColor(color)
            }
            Text(value)
                .font(.title2)
                .fontWeight(.heavy)
                .foregroundColor(AdminTheme.navyDark)
            Text(subtitle)
                .font(.caption2)
                .foregroundColor(.secondary)
        }
        .padding(14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(AdminTheme.cardBackground)
        .cornerRadius(16)
        .overlay(RoundedRectangle(cornerRadius: 16).stroke(AdminTheme.border, lineWidth: 1))
    }
    
    private var pendingPreviewSection: some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack {
                Text("Solicitudes recientes por autorizar")
                    .font(.headline)
                    .foregroundColor(AdminTheme.navyDark)
                Spacer()
                Button("Ver todas") {
                    vm.selectedTab = 1
                }
                .font(.caption)
                .fontWeight(.bold)
                .foregroundColor(AdminTheme.primary)
            }
            
            ForEach(vm.pendingDoctors.prefix(3)) { doc in
                HStack(spacing: 12) {
                    VStack(alignment: .leading, spacing: 3) {
                        Text(doc.name)
                            .font(.subheadline)
                            .fontWeight(.bold)
                            .foregroundColor(AdminTheme.navyDark)
                        Text("\(doc.professionalSpecialty) · Mat. \(doc.medicalLicenseNumber)")
                            .font(.caption)
                            .foregroundColor(.secondary)
                    }
                    Spacer()
                    Button {
                        Task { await vm.approveDoctor(doc) }
                    } label: {
                        Text("Autorizar")
                            .font(.caption)
                            .fontWeight(.bold)
                            .padding(.horizontal, 12)
                            .padding(.vertical, 7)
                            .background(AdminTheme.approvedGreen)
                            .foregroundColor(.white)
                            .cornerRadius(8)
                    }
                }
                .padding(12)
                .background(Color(UIColor.tertiarySystemBackground))
                .cornerRadius(12)
                .overlay(RoundedRectangle(cornerRadius: 12).stroke(AdminTheme.border, lineWidth: 1))
            }
        }
        .padding(16)
        .background(AdminTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(AdminTheme.border, lineWidth: 1))
    }
}
