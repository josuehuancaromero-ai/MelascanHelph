import SwiftUI
import PhotosUI

struct DoctorProfileView: View {
    @EnvironmentObject var vm: DoctorPortalViewModel
    @ObservedObject private var avatarStore = DoctorAvatarStore.shared
    @Environment(\.dismiss) private var dismiss
    
    var isPresentedModally: Bool = false
    
    @State private var name = ""
    @State private var specialty = ""
    @State private var license = ""
    @State private var phone = ""
    @State private var city = ""
    @State private var modality = "presencial"
    @State private var address = ""
    @State private var latStr = ""
    @State private var lngStr = ""
    @State private var hasDigitalStamp = true
    @State private var showSavedAlert = false
    @State private var showPrivacyPolicy = false
    @State private var selectedAvatarItem: PhotosPickerItem? = nil
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // Tarjeta resumen del Especialista
                    headerCard
                    
                    // Formulario de Perfil Profesional (#professional-profile-form)
                    formCard
                    
                    // Seguridad Biométrica
                    VStack(alignment: .leading, spacing: 8) {
                        Toggle(isOn: $vm.biometricLockEnabled) {
                            Label("Proteger acceso con Face ID / Código", systemImage: "faceid")
                                .font(.subheadline)
                                .fontWeight(.semibold)
                                .foregroundColor(DoctorTheme.ink)
                        }
                        .tint(DoctorTheme.primary)
                        Text("Solicita verificación biométrica al abrir la aplicación para resguardar las historias clínicas.")
                            .font(.caption)
                            .foregroundColor(.secondary)
                    }
                    .padding(16)
                    .background(DoctorTheme.cardBackground)
                    .cornerRadius(16)
                    .overlay(RoundedRectangle(cornerRadius: 16).stroke(DoctorTheme.lineBorder, lineWidth: 1))
                    
                    // Política de Privacidad y Uso Clínico
                    Button {
                        showPrivacyPolicy = true
                    } label: {
                        HStack {
                            Image(systemName: "hand.raised.fill")
                                .foregroundColor(DoctorTheme.primary)
                            Text("Política de Privacidad y Uso Clínico")
                                .font(.subheadline)
                                .fontWeight(.semibold)
                                .foregroundColor(DoctorTheme.ink)
                            Spacer()
                            Image(systemName: "chevron.right")
                                .font(.caption)
                                .foregroundColor(.secondary)
                        }
                        .padding(16)
                        .background(DoctorTheme.cardBackground)
                        .cornerRadius(16)
                        .overlay(RoundedRectangle(cornerRadius: 16).stroke(DoctorTheme.lineBorder, lineWidth: 1))
                    }
                    
                    // Cerrar Sesión
                    Button(role: .destructive) {
                        dismiss()
                        vm.logout()
                    } label: {
                        HStack {
                            Image(systemName: "rectangle.portrait.and.arrow.right")
                            Text("Cerrar sesión")
                                .fontWeight(.bold)
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 15)
                        .background(DoctorTheme.statusCancelled.opacity(0.1))
                        .foregroundColor(DoctorTheme.statusCancelled)
                        .cornerRadius(16)
                    }
                }
                .padding()
            }
            .background(DoctorTheme.background)
            .navigationTitle("Mi Perfil Profesional")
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
            }
            .onChange(of: selectedAvatarItem) { _, newItem in
                guard let newItem, let docId = vm.currentDoctor?.id else { return }
                Task {
                    if let data = try? await newItem.loadTransferable(type: Data.self),
                       let uiImg = UIImage(data: data) {
                        await MainActor.run {
                            avatarStore.saveAvatar(uiImg, for: docId)
                        }
                    }
                }
            }
            .onAppear {
                loadProfileFields()
            }
            .alert("Perfil Actualizado", isPresented: $showSavedAlert) {
                Button("Aceptar", role: .cancel) { }
            } message: {
                Text("Los datos profesionales y coordenadas del consultorio se guardaron correctamente.")
            }
            .sheet(isPresented: $showPrivacyPolicy) {
                PrivacyPolicyView()
            }
        }
    }
    
    private var headerCard: some View {
        HStack(spacing: 14) {
            PhotosPicker(selection: $selectedAvatarItem, matching: .images) {
                ZStack(alignment: .bottomTrailing) {
                    if let docId = vm.currentDoctor?.id,
                       let uiImage = avatarStore.avatarImage(for: docId) {
                        Image(uiImage: uiImage)
                            .resizable()
                            .scaledToFill()
                            .frame(width: 62, height: 62)
                            .clipShape(Circle())
                            .overlay(Circle().stroke(Color.white.opacity(0.6), lineWidth: 2))
                    } else {
                        ZStack {
                            Circle()
                                .fill(Color.white.opacity(0.2))
                                .frame(width: 62, height: 62)
                            Text(String((vm.currentDoctor?.name ?? "D").prefix(1)).uppercased())
                                .font(.title2)
                                .fontWeight(.heavy)
                                .foregroundColor(.white)
                        }
                    }
                    
                    Image(systemName: "camera.circle.fill")
                        .font(.system(size: 19))
                        .foregroundStyle(.white, DoctorTheme.ink)
                }
            }
            .buttonStyle(.plain)
            
            VStack(alignment: .leading, spacing: 3) {
                Text(vm.currentDoctor?.name ?? "Especialista")
                    .font(.title3)
                    .fontWeight(.bold)
                    .foregroundColor(.white)
                Text(vm.currentDoctor?.email ?? "")
                    .font(.caption)
                    .foregroundColor(.white.opacity(0.85))
                Text("Cuenta Verificada · Matrícula \(vm.currentDoctor?.medicalLicenseNumber ?? "")")
                    .font(.caption2)
                    .fontWeight(.bold)
                    .padding(.horizontal, 10)
                    .padding(.vertical, 3)
                    .background(Color.white)
                    .foregroundColor(DoctorTheme.ink)
                    .clipShape(Capsule())
                    .padding(.top, 2)
            }
            Spacer()
        }
        .padding(18)
        .background(DoctorTheme.headerGradient)
        .cornerRadius(20)
    }
    
    private var formCard: some View {
        VStack(alignment: .leading, spacing: 14) {
            Text("Perfil profesional")
                .font(.headline)
                .foregroundColor(DoctorTheme.ink)
            Text("Datos del especialista, registro profesional y sello gráfico para documentos.")
                .font(.caption)
                .foregroundColor(.secondary)
            
            field(label: "Nombre profesional", text: $name)
            
            VStack(alignment: .leading, spacing: 4) {
                Text("Correo de acceso")
                    .font(.caption).foregroundColor(.secondary)
                Text(vm.currentDoctor?.email ?? "")
                    .font(.subheadline)
                    .foregroundColor(.secondary)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(11)
                    .background(Color(UIColor.quaternarySystemFill))
                    .cornerRadius(10)
            }
            
            HStack(spacing: 10) {
                field(label: "Especialidad", text: $specialty)
                field(label: "Matrícula / colegiatura", text: $license)
            }
            
            HStack(spacing: 10) {
                field(label: "Teléfono profesional", text: $phone)
                field(label: "Ciudad del consultorio", text: $city)
            }
            
            VStack(alignment: .leading, spacing: 4) {
                Text("Modalidad de atención")
                    .font(.caption).foregroundColor(.secondary)
                Picker("Modalidad", selection: $modality) {
                    Text("Presencial").tag("presencial")
                    Text("Virtual").tag("virtual")
                    Text("Presencial y virtual").tag("ambas")
                }
                .pickerStyle(.segmented)
            }
            
            field(label: "Dirección del consultorio", text: $address)
            
            // Coordenadas GPS
            VStack(alignment: .leading, spacing: 6) {
                HStack {
                    Text("Ubicación GPS del Consultorio")
                        .font(.caption)
                        .fontWeight(.semibold)
                        .foregroundColor(.secondary)
                    Spacer()
                    Button {
                        latStr = "-17.3895"
                        lngStr = "-66.1568"
                    } label: {
                        Label("Usar GPS", systemImage: "location.fill")
                            .font(.caption)
                            .fontWeight(.bold)
                            .foregroundColor(DoctorTheme.primary)
                    }
                }
                
                HStack(spacing: 10) {
                    field(label: "Latitud GPS", text: $latStr)
                    field(label: "Longitud GPS", text: $lngStr)
                }
            }
            
            // Firma / Sello Gráfico
            VStack(alignment: .leading, spacing: 8) {
                Text("Firma / sello gráfico para recetas y certificados")
                    .font(.caption)
                    .fontWeight(.semibold)
                    .foregroundColor(.secondary)
                
                HStack {
                    VStack(alignment: .leading, spacing: 2) {
                        Text(name.isEmpty ? "Dr. Especialista" : name)
                            .font(.caption)
                            .italic()
                            .fontWeight(.bold)
                            .foregroundColor(DoctorTheme.primary)
                        Text("\(specialty) · \(license)")
                            .font(.caption2)
                            .foregroundColor(.secondary)
                    }
                    .padding(12)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .background(DoctorTheme.primaryLight)
                    .cornerRadius(10)
                    .overlay(
                        RoundedRectangle(cornerRadius: 10)
                            .stroke(DoctorTheme.primary.opacity(0.35), style: StrokeStyle(lineWidth: 1, dash: [4]))
                    )
                }
            }
            
            Button {
                vm.updateProfessionalProfile(
                    name: name,
                    specialty: specialty,
                    license: license,
                    phone: phone,
                    city: city,
                    modality: modality,
                    address: address,
                    latitude: Double(latStr),
                    longitude: Double(lngStr),
                    signatureData: nil
                )
                showSavedAlert = true
            } label: {
                Text("Guardar perfil")
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
                    .background(DoctorTheme.headerGradient)
                    .foregroundColor(.white)
                    .cornerRadius(14)
            }
        }
        .padding(18)
        .background(DoctorTheme.cardBackground)
        .cornerRadius(18)
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(DoctorTheme.lineBorder, lineWidth: 1))
    }
    
    private func field(label: String, text: Binding<String>) -> some View {
        VStack(alignment: .leading, spacing: 4) {
            Text(label)
                .font(.caption)
                .foregroundColor(.secondary)
            TextField(label, text: text)
                .font(.subheadline)
                .padding(10)
                .background(Color(UIColor.tertiarySystemFill))
                .cornerRadius(10)
        }
    }
    
    private func loadProfileFields() {
        guard let doc = vm.currentDoctor else { return }
        name = doc.name
        specialty = doc.professionalSpecialty
        license = doc.medicalLicenseNumber
        phone = doc.professionalPhone ?? ""
        city = doc.clinicCity ?? "Cochabamba"
        modality = doc.consultationMode
        address = doc.clinicAddress ?? ""
        latStr = doc.clinicLatitude.map { String(format: "%.4f", $0) } ?? "-17.3895"
        lngStr = doc.clinicLongitude.map { String(format: "%.4f", $0) } ?? "-66.1568"
    }
}
