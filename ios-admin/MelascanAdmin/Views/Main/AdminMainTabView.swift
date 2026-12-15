import SwiftUI

struct AdminMainTabView: View {
    @EnvironmentObject var vm: AdminPortalViewModel
    
    var body: some View {
        TabView(selection: $vm.selectedTab) {
            AdminDashboardView()
                .tabItem {
                    Label("Panel", systemImage: "shield.checkered")
                }
                .tag(0)
            
            DoctorVerificationView()
                .tabItem {
                    Label("Solicitudes", systemImage: "person.badge.key.fill")
                }
                .badge(vm.pendingDoctors.count)
                .tag(1)
            
            AdminDirectoryView()
                .tabItem {
                    Label("Directorio", systemImage: "person.2.fill")
                }
                .tag(2)
        }
        .tint(AdminTheme.navyDark)
    }
}
