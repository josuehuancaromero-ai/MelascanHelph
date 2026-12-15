import SwiftUI

struct MainTabView: View {
    @State private var selectedTab = 0
    @State private var showProfileSheet = false
    
    var body: some View {
        TabView(selection: $selectedTab) {
            HomeView()
                .tabItem {
                    Label("Inicio", systemImage: "house.fill")
                }
                .tag(0)
            
            EvolutionGalleryView()
                .tabItem {
                    Label("Seguimiento", systemImage: "chart.xyaxis.line")
                }
                .tag(1)
            
            AppointmentsView()
                .tabItem {
                    Label("Citas", systemImage: "calendar")
                }
                .tag(2)
            
            NearbyHospitalsView()
                .tabItem {
                    Label("Especialistas", systemImage: "stethoscope")
                }
                .tag(3)
        }
        .tint(AppTheme.primary)
        .sheet(isPresented: $showProfileSheet) {
            ProfileView(isPresentedModally: true)
        }
        .onReceive(NotificationCenter.default.publisher(for: NSNotification.Name("MelascanGoToAppointments"))) { _ in
            selectedTab = 2
        }
        .onReceive(NotificationCenter.default.publisher(for: NSNotification.Name("MelascanOpenProfile"))) { _ in
            showProfileSheet = true
        }
    }
}
