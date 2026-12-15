import tkinter as tk
from tkinter import filedialog, messagebox

import matplotlib.pyplot as plt
import numpy as np
import tensorflow as tf
from PIL import Image, ImageTk
from tensorflow.keras.preprocessing import image

# 1. Cargar ambos modelos
print("Cargando modelos del sistema orquestado...")
modelo_tumoral = tf.keras.models.load_model("modelo_melanoma_abcde.h5")
modelo_inflamatorio = tf.keras.models.load_model("modelo_inflamatorias.h5")
print("¡Ambos modelos cargados con éxito!\n")

# Clases de cada modelo
clases_tumorales = [
    "Queratosis actínica (akiec)",
    "Carcinoma basocelular (bcc)",
    "Queratosis benigna (bkl)",
    "Dermatofibroma (df)",
    "Melanoma (mel)",
    "Lunar común (nv)",
    "Lesión vascular (vasc)",
]

clases_inflamatorias = ["Acné (Acne)", "Eczema", "Psoriasis"]


def preprocesar_imagen_sin_deformar(img_original, target_size=(128, 128)):
    """Aplica Center Crop automático para mantener la proporción de aspecto sin estirar la imagen."""
    ancho, alto = img_original.size
    min_dim = min(ancho, alto)

    left = (ancho - min_dim) / 2
    top = (alto - min_dim) / 2
    right = (ancho + min_dim) / 2
    bottom = (alto + min_dim) / 2

    img_cropped = img_original.crop((left, top, right, bottom))
    img_resized = img_cropped.resize(target_size, Image.Resampling.LANCZOS)
    return img_resized


def recortar_manual_a_128(img_original, box_coords, target_size=(128, 128)):
    """Recorta la región elegida manualmente y la redimensiona a 128x128 px sin deformar."""
    x1, y1, x2, y2 = box_coords
    left, right = sorted((int(x1), int(x2)))
    top, bottom = sorted((int(y1), int(y2)))

    ancho_img, alto_img = img_original.size
    left = max(0, min(left, ancho_img - 1))
    right = max(left + 1, min(right, ancho_img))
    top = max(0, min(top, alto_img - 1))
    bottom = max(top + 1, min(bottom, alto_img))

    img_cropped = img_original.crop((left, top, right, bottom))
    img_resized = img_cropped.resize(target_size, Image.Resampling.LANCZOS)
    return img_resized


def seleccionar_modo_y_recorte(img_original):
    """
    Ventana interactiva para que el usuario elija entre:
    - Recorte manual arrastrando un cuadrado sobre la lesión
    - Recorte automático central (Center Crop)
    """
    resultado = {"img_128": None, "modo": None}

    ventana = tk.Tk()
    ventana.title("Melascan · Elegir Recorte de Imagen (128×128 px)")
    ventana.configure(bg="#F5F7FA")
    ventana.attributes("-topmost", True)

    ancho_orig, alto_orig = img_original.size
    max_w, max_h = 680, 520
    escala = min(max_w / ancho_orig, max_h / alto_orig, 1.0)
    disp_w = max(1, int(ancho_orig * escala))
    disp_h = max(1, int(alto_orig * escala))

    img_preview = img_original.resize((disp_w, disp_h), Image.Resampling.LANCZOS)
    tk_img = ImageTk.PhotoImage(img_preview)

    header = tk.Label(
        ventana,
        text="Arrastra con el mouse sobre la lesión para recortar manualmente a 128×128 px,\n"
             "o usa el recorte automático central.",
        bg="#F5F7FA",
        fg="#0B4B5B",
        font=("Helvetica", 12, "bold"),
        pady=10,
    )
    header.pack()

    info_var = tk.StringVar(value="Sin selección manual aún (arrastra sobre la imagen)")
    info_lbl = tk.Label(
        ventana,
        textvariable=info_var,
        bg="#F5F7FA",
        fg="#475569",
        font=("Helvetica", 10),
    )
    info_lbl.pack(pady=(0, 6))

    canvas = tk.Canvas(
        ventana,
        width=disp_w,
        height=disp_h,
        cursor="crosshair",
        highlightthickness=2,
        highlightbackground="#0B4B5B",
    )
    canvas.pack(padx=16, pady=6)
    canvas.create_image(0, 0, anchor="nw", image=tk_img)
    canvas.image = tk_img  # Mantener referencia

    estado = {"start_x": 0, "start_y": 0, "rect_id": None, "box_disp": None}

    def al_presionar(event):
        estado["start_x"] = max(0, min(event.x, disp_w))
        estado["start_y"] = max(0, min(event.y, disp_h))
        if estado["rect_id"] is not None:
            canvas.delete(estado["rect_id"])
        estado["rect_id"] = canvas.create_rectangle(
            estado["start_x"],
            estado["start_y"],
            estado["start_x"],
            estado["start_y"],
            outline="#00E5FF",
            width=3,
            dash=(6, 4),
        )

    def al_arrastrar(event):
        if estado["rect_id"] is None:
            return
        cur_x = max(0, min(event.x, disp_w))
        cur_y = max(0, min(event.y, disp_h))

        dx = cur_x - estado["start_x"]
        dy = cur_y - estado["start_y"]
        lado = max(abs(dx), abs(dy))

        # Cuadrado perfecto para no deformar al llevarlo a 128x128 px
        sign_x = 1 if dx >= 0 else -1
        sign_y = 1 if dy >= 0 else -1

        end_x = max(0, min(estado["start_x"] + sign_x * lado, disp_w))
        end_y = max(0, min(estado["start_y"] + sign_y * lado, disp_h))
        lado_real = min(abs(end_x - estado["start_x"]), abs(end_y - estado["start_y"]))

        end_x = estado["start_x"] + sign_x * lado_real
        end_y = estado["start_y"] + sign_y * lado_real

        canvas.coords(
            estado["rect_id"],
            estado["start_x"],
            estado["start_y"],
            end_x,
            end_y,
        )
        estado["box_disp"] = (estado["start_x"], estado["start_y"], end_x, end_y)
        px_real = int(lado_real / escala)
        info_var.set(f"Selección manual: {px_real}×{px_real} px → se ajustará a 128×128 px")

    canvas.bind("<ButtonPress-1>", al_presionar)
    canvas.bind("<B1-Motion>", al_arrastrar)

    def confirmar_manual():
        box = estado["box_disp"]
        if not box or abs(box[2] - box[0]) < 12 or abs(box[3] - box[1]) < 12:
            messagebox.showwarning(
                "Selección muy pequeña",
                "Arrastra con el mouse un recuadro sobre la lesión antes de continuar, "
                "o elige el recorte automático.",
                parent=ventana,
            )
            return
        orig_box = (
            box[0] / escala,
            box[1] / escala,
            box[2] / escala,
            box[3] / escala,
        )
        resultado["img_128"] = recortar_manual_a_128(img_original, orig_box)
        resultado["modo"] = "Manual (128×128 px)"
        ventana.destroy()

    def confirmar_automatico():
        resultado["img_128"] = preprocesar_imagen_sin_deformar(img_original)
        resultado["modo"] = "Automático Central (128×128 px)"
        ventana.destroy()

    def cancelar():
        ventana.destroy()

    btn_frame = tk.Frame(ventana, bg="#F5F7FA", pady=12)
    btn_frame.pack(fill="x", padx=16)

    tk.Button(
        btn_frame,
        text="✂️ Usar Recorte Manual (128×128)",
        command=confirmar_manual,
        bg="#0B4B5B",
        fg="white",
        activebackground="#083844",
        activeforeground="white",
        font=("Helvetica", 11, "bold"),
        padx=14,
        pady=8,
        relief="flat",
        cursor="hand2",
    ).pack(side="left", padx=4)

    tk.Button(
        btn_frame,
        text="⚡ Recorte Automático Central",
        command=confirmar_automatico,
        bg="#E2E8F0",
        fg="#0F172A",
        font=("Helvetica", 11, "bold"),
        padx=14,
        pady=8,
        relief="flat",
        cursor="hand2",
    ).pack(side="left", padx=4)

    tk.Button(
        btn_frame,
        text="Cancelar",
        command=cancelar,
        bg="#FEE2E2",
        fg="#991B1B",
        font=("Helvetica", 10),
        padx=12,
        pady=8,
        relief="flat",
        cursor="hand2",
    ).pack(side="right", padx=4)

    ventana.mainloop()
    return resultado["img_128"], resultado["modo"]


def diagnosticar():
    root = tk.Tk()
    root.withdraw()
    root.attributes("-topmost", True)

    ruta_imagen = filedialog.askopenfilename(
        title="Selecciona una imagen de la piel",
        filetypes=[
            ("Archivos de Imagen", "*.jpg *.jpeg *.png"),
            ("Todos los archivos", "*.*"),
        ],
    )
    root.destroy()

    if not ruta_imagen:
        print("No se seleccionó ninguna imagen.")
        return

    img_original = Image.open(ruta_imagen).convert("RGB")
    img_128, modo_recorte = seleccionar_modo_y_recorte(img_original)

    if img_128 is None:
        print("Operación cancelada por el usuario.")
        return

    # Preprocesamiento final para MobileNetV2 (128x128 normalizado)
    img_array = image.img_to_array(img_128) / 255.0
    img_array = np.expand_dims(img_array, axis=0)

    # Evaluación en ambos modelos
    pred_tum = modelo_tumoral.predict(img_array)[0]
    pred_inf = modelo_inflamatorio.predict(img_array)[0]

    conf_tum = np.max(pred_tum) * 100
    conf_inf = np.max(pred_inf) * 100

    # Lógica de enrutamiento basada en confianza
    if conf_inf > conf_tum:
        idx = np.argmax(pred_inf)
        diagnostico = clases_inflamatorias[idx]
        confianza = conf_inf
        categoria = "Afección Inflamatoria / Facial"
        color = "darkblue"
    else:
        idx = np.argmax(pred_tum)
        diagnostico = clases_tumorales[idx]
        confianza = conf_tum
        categoria = "Lesión Tumoral / Pigmentada"
        color = (
            "red"
            if ("mel" in diagnostico or "bcc" in diagnostico)
            else "darkblue"
        )

    # Consola
    print("\n" + "=" * 55)
    print("           DIAGNÓSTICO DEL SISTEMA ORQUESTADO")
    print("=" * 55)
    print(f"Modo de Recorte:       {modo_recorte}")
    print(f"Categoría Evaluada:    {categoria}")
    print(f"Diagnóstico Principal: {diagnostico}")
    print(f"Nivel de Confianza:    {confianza:.2f}%")
    print("=" * 55 + "\n")

    # Ventana de visualización comparando original vs entrada exacta 128x128
    fig, axes = plt.subplots(1, 2, figsize=(10, 5))
    axes[0].imshow(img_original)
    axes[0].set_title("Imagen Original", fontsize=11)
    axes[0].axis("off")

    axes[1].imshow(img_128)
    axes[1].set_title(
        f"[{categoria}]\nDiagnóstico: {diagnostico}\nConfianza: {confianza:.1f}% · {modo_recorte}",
        color=color,
        fontweight="bold",
        fontsize=10,
    )
    axes[1].axis("off")

    plt.tight_layout()
    plt.show()


if __name__ == "__main__":
    diagnosticar()
