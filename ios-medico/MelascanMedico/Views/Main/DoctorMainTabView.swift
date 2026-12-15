import SwiftUI

struct DoctorMainTabView: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
    @State private var showProfileSheet = false
    
    var body: some View {
        TabView(selection: $vm.selectedTab) {
            DoctorDashboardView()
                .tabItem {
                    Label("Dashboard", systemImage: "square.grid.2x2.fill")
                }
                .tag(0)
            
            ActiveConsultationView()
                .tabItem {
                    Label("Consulta", systemImage: "cross.case.fill")
                }
                .tag(1)
            
            PatientClinicalHistoryView()
                .tabItem {
                    Label("Historia", systemImage: "clock.arrow.circlepath")
                }
                .tag(2)
            
            ScheduleAndReportsView()
                .tabItem {
                    Label("Agenda y Rep.", systemImage: "calendar.badge.clock")
                }
                .tag(3)
        }
        .tint(DoctorTheme.primary)
        .sheet(isPresented: $showProfileSheet) {
            DoctorProfileView(isPresentedModally: true)
        }
        .onReceive(NotificationCenter.default.publisher(for: NSNotification.Name("MelascanDoctorOpenProfile"))) { _ in
            showProfileSheet = true
        }
    }
}
