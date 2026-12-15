import SwiftUI

@main
struct MelascanAdminApp: App {
    @StateObject private var portalVM = AdminPortalViewModel()
    
    var body: some Scene {
        WindowGroup {
            Group {
                if !portalVM.isAuthenticated {
                    AdminLoginView()
                } else if !portalVM.isBiometricUnlocked {
                    VStack(spacing: 18) {
                        Image(systemName: "faceid")
                            .font(.system(size: 56))
                            .foregroundColor(AdminTheme.navyDark)
                        Text("Portal Administrativo Protegido")
                            .font(.title3)
                            .fontWeight(.bold)
                            .foregroundColor(AdminTheme.navyDark)
                        Text("Verifica tu identidad para autorizar especialistas y gestionar la plataforma.")
                            .font(.subheadline)
                            .foregroundColor(.secondary)
                            .multilineTextAlignment(.center)
                            .padding(.horizontal)
                        Button("Desbloquear con Face ID") {
                            Task { await portalVM.unlockWithBiometrics() }
                        }
                        .buttonStyle(.borderedProminent)
                        .tint(AdminTheme.navyDark)
                    }
                    .frame(maxWidth: .infinity, maxHeight: .infinity)
                    .background(AdminTheme.background)
                } else {
                    AdminMainTabView()
                }
            }
            .environmentObject(portalVM)
        }
    }
}
