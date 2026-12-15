import SwiftUI

struct RiskBadgeView: View {
    let level: String
    var score: Double? = nil
    
    var body: some View {
        HStack(spacing: 6) {
            Circle()
                .fill(AppTheme.riskColor(for: level))
                .frame(width: 8, height: 8)
            
            Text("Riesgo \(level.capitalized)")
                .font(.subheadline)
                .fontWeight(.bold)
                .foregroundColor(AppTheme.riskColor(for: level))
            
            if let score = score {
                Text(String(format: "(%.1f/5.0)", score))
                    .font(.caption)
                    .foregroundColor(.secondary)
            }
        }
        .padding(.horizontal, 10)
        .padding(.vertical, 5)
        .background(AppTheme.riskColor(for: level).opacity(0.12))
        .clipShape(Capsule())
    }
}

// MARK: - Selector Visual de Fototipos de Piel y Color de Cabello

struct PhototypeGridSelector: View {
    let title: String
    let options: [PhototypeOption]
    @Binding var selection: String
    var isSkinTone: Bool = true
    
    private let columns = [
        GridItem(.flexible(), spacing: 12),
        GridItem(.flexible(), spacing: 12)
    ]
    
    var body: some View {
        VStack(alignment: .leading, spacing: 10) {
            HStack(spacing: 6) {
                Image(systemName: isSkinTone ? "hand.raised.fingers.spread.fill" : "person.crop.circle.fill")
                    .foregroundColor(AppTheme.primary)
                Text(title)
                    .font(.subheadline)
                    .fontWeight(.semibold)
            }
            
            LazyVGrid(columns: columns, spacing: 12) {
                ForEach(options) { option in
                    let isSelected = selection.localizedCaseInsensitiveContains(option.id) || selection == option.id
                    
                    Button {
                        withAnimation(.easeInOut(duration: 0.18)) {
                            selection = option.id
                        }
                    } label: {
                        VStack(spacing: 8) {
                            ZStack {
                                // Círculo con el tono real de piel o cabello
                                if let secondary = option.secondaryColor {
                                    Circle()
                                        .fill(
                                            LinearGradient(
                                                colors: [option.primaryColor, secondary],
                                                startPoint: .topLeading,
                                                endPoint: .bottomTrailing
                                            )
                                        )
                                        .frame(width: 42, height: 42)
                                        .shadow(color: .black.opacity(0.15), radius: 3, x: 0, y: 2)
                                } else {
                                    Circle()
                                        .fill(option.primaryColor)
                                        .frame(width: 42, height: 42)
                                        .overlay(
                                            Circle()
                                                .stroke(option.borderColor ?? Color.black.opacity(0.1), lineWidth: 1)
                                        )
                                        .shadow(color: .black.opacity(0.12), radius: 3, x: 0, y: 2)
                                }
                                
                                // Icono representativo de piel/cabello o check al seleccionar
                                if isSelected {
                                    Image(systemName: "checkmark")
                                        .font(.system(size: 16, weight: .bold))
                                        .foregroundColor(option.id == "Muy Clara" || option.id == "Trigueña" ? .black : .white)
                                } else {
                                    Image(systemName: isSkinTone ? "sparkles" : "person.fill")
                                        .font(.system(size: 14))
                                        .foregroundColor(
                                            (option.id == "Muy Clara" || option.id == "Trigueña")
                                            ? Color.black.opacity(0.35)
                                            : Color.white.opacity(0.5)
                                        )
                                }
                            }
                            
                            Text(option.title)
                                .font(.subheadline)
                                .fontWeight(.bold)
                                .foregroundColor(isSelected ? AppTheme.primaryDark : .primary)
                            
                            if let subtitle = option.subtitle {
                                Text(subtitle)
                                    .font(.caption2)
                                    .foregroundColor(isSelected ? AppTheme.primary : .secondary)
                                    .lineLimit(1)
                            }
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 12)
                        .padding(.horizontal, 8)
                        .background(
                            RoundedRectangle(cornerRadius: 14)
                                .fill(isSelected ? AppTheme.primaryLight.opacity(0.65) : Color(UIColor.tertiarySystemBackground))
                        )
                        .overlay(
                            RoundedRectangle(cornerRadius: 14)
                                .stroke(isSelected ? AppTheme.primary : Color(UIColor.separator).opacity(0.35), lineWidth: isSelected ? 2.2 : 1)
                        )
                    }
                    .buttonStyle(.plain)
                }
            }
        }
    }
}
