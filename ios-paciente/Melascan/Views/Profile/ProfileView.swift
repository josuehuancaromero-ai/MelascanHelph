import SwiftUI
import PhotosUI

struct ProfileView: View {
    @EnvironmentObject var authVM: AuthViewModel
    @ObservedObject private var avatarStore = AvatarStore.shared
    @Environment(\.dismiss) private var dismiss
    
    var isPresentedModally: Bool = false
    
    @State private var showEditProfile = false
    @State private var showPrivacyPolicy = false
    @State private var selectedAvatarItem: PhotosPickerItem? = nil
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    if let user = authVM.currentUser, let perfil = user.perfil {
                        // Card 1: Estado de Cuenta (Encabezado principal armónico)
                        accountStatusCard(user: user)
                        
                        // Card 2: Información Personal
                        personalInfoCard(perfil: perfil)
                        
                        // Card 3: Ubicación
                        locationCard(perfil: perfil)
                        
                        // Card 4: ¿Cómo nos Conociste?
                        referralCard(perfil: perfil)
                    } else {
                        // Si el perfil no está completado
                        VStack(spacing: 12) {
                            Image(systemName: "exclamationmark.triangle.fill")
                                .font(.largeTitle)
                                .foregroundColor(AppTheme.riskModerate)
                            Text("Perfil no completado")
                                .font(.headline)
                            Text("Por favor, completa tu perfil dermatológico antes de continuar.")
                                .font(.subheadline)
                                .foregroundColor(.secondary)
                                .multilineTextAlignment(.center)
                            
                            Button("Completar Perfil") {
                                showEditProfile = true
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(AppTheme.primary)
                        }
                        .padding(24)
                        .frame(maxWidth: .infinity)
                        .background(AppTheme.cardBackground)
                        .cornerRadius(18)
                    }
                    
                    // Política de Privacidad y Aviso Médico
                    Button {
                        showPrivacyPolicy = true
                    } label: {
                        HStack {
                            Image(systemName: "hand.raised.fill")
                                .foregroundColor(AppTheme.primary)
                            Text("Política de Privacidad y Aviso Médico")
                                .font(.subheadline)
                                .fontWeight(.semibold)
                                .foregroundColor(AppTheme.primaryDark)
                            Spacer()
                            Image(systemName: "chevron.right")
                                .font(.caption)
                                .foregroundColor(.secondary)
                        }
                        .padding(16)
                        .background(AppTheme.cardBackground)
                        .cornerRadius(16)
                        .overlay(RoundedRectangle(cornerRadius: 16).stroke(AppTheme.subtleBorder, lineWidth: 1))
                    }
                    
                    // Botón Cerrar Sesión
                    Button(role: .destructive) {
                        dismiss()
                        authVM.logout()
                    } label: {
                        HStack(spacing: 8) {
                            Image(systemName: "rectangle.portrait.and.arrow.right")
                            Text("Cerrar Sesión")
                                .fontWeight(.bold)
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 15)
                        .background(AppTheme.riskHigh.opacity(0.1))
                        .foregroundColor(AppTheme.riskHigh)
                        .cornerRadius(16)
                        .overlay(
                            RoundedRectangle(cornerRadius: 16)
                                .stroke(AppTheme.riskHigh.opacity(0.25), lineWidth: 1)
                        )
                    }
                    .padding(.top, 4)
                }
                .padding()
            }
            .background(AppTheme.background)
            .navigationTitle("Mi Perfil")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                if isPresentedModally {
                    ToolbarItem(placement: .topBarLeading) {
                        Button("Listo") {
                            dismiss()
                        }
                        .fontWeight(.semibold)
                    }
                }
                ToolbarItem(placement: .primaryAction) {
                    Button {
                        showEditProfile = true
                    } label: {
                        Label("Editar", systemImage: "slider.horizontal.3")
                    }
                }
            }
            .onChange(of: selectedAvatarItem) { _, newItem in
                guard let newItem, let userId = authVM.currentUser?.id else { return }
                Task {
                    if let data = try? await newItem.loadTransferable(type: Data.self),
                       let uiImg = UIImage(data: data) {
                        await MainActor.run {
                            avatarStore.saveAvatar(uiImg, for: userId)
                        }
                    }
                }
            }
            .sheet(isPresented: $showEditProfile) {
                CompleteProfileView(isEditingExisting: true) {
                    showEditProfile = false
                }
            }
            .sheet(isPresented: $showPrivacyPolicy) {
                PrivacyPolicyView()
            }
        }
    }
    
    // MARK: - Tarjetas con paleta clínica unificada
    
    private func accountStatusCard(user: User) -> some View {
        HStack(spacing: 16) {
            PhotosPicker(selection: $selectedAvatarItem, matching: .images) {
                ZStack(alignment: .bottomTrailing) {
                    if let uiImage = avatarStore.avatarImage(for: user.id) {
                        Image(uiImage: uiImage)
                            .resizable()
                            .scaledToFill()
                            .frame(width: 66, height: 66)
                            .clipShape(Circle())
                            .overlay(Circle().stroke(Color.white.opacity(0.6), lineWidth: 2))
                    } else {
                        ZStack {
                            Circle()
                                .fill(Color.white.opacity(0.2))
                                .frame(width: 66, height: 66)
                            Text(String(user.name.prefix(1)).uppercased())
                                .font(.title)
                                .fontWeight(.heavy)
                                .foregroundColor(.white)
                        }
                    }
                    
                    Image(systemName: "camera.circle.fill")
                        .font(.system(size: 20))
                        .foregroundStyle(.white, AppTheme.primaryDark)
                }
            }
            .buttonStyle(.plain)
            
            VStack(alignment: .leading, spacing: 4) {
                Text(user.name)
                    .font(.title3)
                    .fontWeight(.bold)
                    .foregroundColor(.white)
                
                Text(user.email)
                    .font(.caption)
                    .foregroundColor(.white.opacity(0.85))
                
                HStack(spacing: 5) {
                    Image(systemName: "checkmark.seal.fill")
                        .font(.caption2)
                    Text("Perfil Clínico Completo")
                        .font(.caption2)
                        .fontWeight(.bold)
                }
                .padding(.horizontal, 10)
                .padding(.vertical, 4)
                .background(Color.white)
                .foregroundColor(AppTheme.primaryDark)
                .clipShape(Capsule())
                .padding(.top, 4)
            }
            Spacer()
        }
        .padding(20)
        .background(AppTheme.heroGradient)
        .cornerRadius(20)
        .shadow(color: AppTheme.primary.opacity(0.28), radius: 10, x: 0, y: 5)
    }
    
    private func personalInfoCard(perfil: PatientProfile) -> some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack(spacing: 8) {
                Image(systemName: "person.text.rectangle.fill")
                    .foregroundColor(AppTheme.primary)
                Text("Información Personal y Fototipo")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            
            Divider()
            
            HStack {
                VStack(alignment: .leading, spacing: 3) {
                    Text("Nombre Completo")
                        .font(.caption)
                        .foregroundColor(.secondary)
                    Text(perfil.nombreCompleto)
                        .font(.subheadline)
                        .fontWeight(.bold)
                }
                Spacer()
                VStack(alignment: .trailing, spacing: 3) {
                    Text("Edad")
                        .font(.caption)
                        .foregroundColor(.secondary)
                    Text("\(perfil.edad) años")
                        .font(.subheadline)
                        .fontWeight(.bold)
                }
            }
            
            Divider()
            
            HStack(spacing: 12) {
                // Insignia de Tono de Piel
                VStack(alignment: .leading, spacing: 6) {
                    Text("Tono de Piel")
                        .font(.caption)
                        .foregroundColor(.secondary)
                    HStack(spacing: 8) {
                        Circle()
                            .fill(PhototypeCatalog.skinColor(for: perfil.colorPiel))
                            .frame(width: 22, height: 22)
                            .overlay(Circle().stroke(Color.black.opacity(0.2), lineWidth: 1))
                            .shadow(color: .black.opacity(0.1), radius: 2, x: 0, y: 1)
                        Text(perfil.colorPiel)
                            .font(.caption)
                            .fontWeight(.bold)
                            .foregroundColor(AppTheme.primaryDark)
                    }
                    .padding(.horizontal, 12)
                    .padding(.vertical, 7)
                    .background(AppTheme.primaryLight)
                    .clipShape(Capsule())
                }
                
                Spacer()
                
                // Insignia de Color de Cabello
                VStack(alignment: .leading, spacing: 6) {
                    Text("Color de Cabello")
                        .font(.caption)
                        .foregroundColor(.secondary)
                    HStack(spacing: 8) {
                        Circle()
                            .fill(PhototypeCatalog.hairColor(for: perfil.colorCabello))
                            .frame(width: 22, height: 22)
                            .overlay(Circle().stroke(Color.black.opacity(0.15), lineWidth: 1))
                            .shadow(color: .black.opacity(0.1), radius: 2, x: 0, y: 1)
                        Text(perfil.colorCabello)
                            .font(.caption)
                            .fontWeight(.bold)
                            .foregroundColor(AppTheme.primaryDark)
                    }
                    .padding(.horizontal, 12)
                    .padding(.vertical, 7)
                    .background(AppTheme.primaryLight)
                    .clipShape(Capsule())
                }
            }
        }
        .frame(maxWidth: .infinity, alignment: .leading)
        .padding(18)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(AppTheme.subtleBorder, lineWidth: 1))
        .shadow(color: .black.opacity(0.025), radius: 6, x: 0, y: 2)
    }
    
    private func locationCard(perfil: PatientProfile) -> some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack(spacing: 8) {
                Image(systemName: "location.circle.fill")
                    .foregroundColor(AppTheme.accent)
                Text("Ubicación")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            
            Divider()
            
            VStack(alignment: .leading, spacing: 4) {
                Text("Lugar de Nacimiento")
                    .font(.caption)
                    .foregroundColor(.secondary)
                Text(perfil.dondeNacio)
                    .font(.subheadline)
                    .fontWeight(.bold)
            }
            
            VStack(alignment: .leading, spacing: 4) {
                Text("Ubicación Actual")
                    .font(.caption)
                    .foregroundColor(.secondary)
                Text(perfil.ubicacionActual)
                    .font(.subheadline)
                    .fontWeight(.bold)
            }
        }
        .frame(maxWidth: .infinity, alignment: .leading)
        .padding(18)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(AppTheme.subtleBorder, lineWidth: 1))
        .shadow(color: .black.opacity(0.025), radius: 6, x: 0, y: 2)
    }
    
    private func referralCard(perfil: PatientProfile) -> some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack(spacing: 8) {
                Image(systemName: "sparkles.rectangle.stack.fill")
                    .foregroundColor(AppTheme.primary)
                Text("¿Cómo nos Conociste?")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            
            Divider()
            
            HStack {
                VStack(alignment: .leading, spacing: 4) {
                    Text("Plataforma de Referencia")
                        .font(.caption)
                        .foregroundColor(.secondary)
                    Text(perfil.plataforma)
                        .font(.subheadline)
                        .fontWeight(.bold)
                }
                Spacer()
                VStack(alignment: .trailing, spacing: 4) {
                    Text("Fecha de Registro")
                        .font(.caption)
                        .foregroundColor(.secondary)
                    Text(perfil.fechaRegistro.formatted(date: .abbreviated, time: .omitted))
                        .font(.subheadline)
                        .fontWeight(.bold)
                }
            }
        }
        .frame(maxWidth: .infinity, alignment: .leading)
        .padding(18)
        .background(AppTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(AppTheme.subtleBorder, lineWidth: 1))
        .shadow(color: .black.opacity(0.025), radius: 6, x: 0, y: 2)
    }
}
