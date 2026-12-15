import os
from glob import glob

import matplotlib.pyplot as plt
import numpy as np
import pandas as pd
import seaborn as sns

# Configuración de estilo
sns.set_theme(style="whitegrid")

# 1. Cargar metadatos
df = pd.read_csv("HAM10000_metadata.csv")

# 2. Mapear imágenes
all_image_paths = {
    os.path.splitext(os.path.basename(x))[0]: x
    for x in glob(os.path.join("*", "*.jpg"))
    + glob(os.path.join("*", "*", "*.jpg"))
}
df["path"] = df["image_id"].map(all_image_paths.get)

# 3. Nombres de diagnósticos
lesion_type_dict = {
    "nv": "Melanocytic nevi",
    "mel": "Melanoma",
    "bkl": "Benign keratosis",
    "bcc": "Basal cell carcinoma",
    "akiec": "Actinic keratoses",
    "vasc": "Vascular lesions",
    "df": "Dermatofibroma",
}
df["diagnostic_name"] = df["dx"].map(lesion_type_dict)

# 4. Limpieza básica
df["age"] = df["age"].fillna(df["age"].median())

# 5. Imprimir confirmación
print("Dataset cargado correctamente:")
print(df[["image_id", "dx", "diagnostic_name", "path"]].head())

# 6. Graficar la distribución de diagnósticos
plt.figure(figsize=(10, 5))
ax = sns.countplot(
    data=df,
    y="diagnostic_name",
    hue="diagnostic_name",
    order=df["diagnostic_name"].value_counts().index,
    palette="viridis",
    legend=False,
)
plt.title("Distribución de Diagnósticos en HAM10000")
plt.xlabel("Cantidad de Imágenes")
plt.ylabel("Diagnóstico")

# Mostrar porcentaje en cada barra
total = len(df)
for p in ax.patches:
    percentage = f"{100 * p.get_width() / total:.1f}%"
    x = p.get_x() + p.get_width() + 40
    y = p.get_y() + p.get_height() / 2
    ax.annotate(percentage, (x, y), ha="center", va="center")

plt.tight_layout()
plt.show()

# 7. Preprocesamiento: División en Train y Test (Stratified)
from sklearn.model_selection import train_test_split
from sklearn.utils.class_weight import compute_class_weight

# Dividir 80% entrenamiento y 20% prueba manteniendo las proporciones
train_df, test_df = train_test_split(
    df, test_size=0.20, random_state=42, stratify=df["dx"]
)

print(f"\n--- División completada ---")
print(f"Imágenes para entrenamiento: {len(train_df)}")
print(f"Imágenes para prueba: {len(test_df)}")

# 8. Calcular pesos de clase para compensar el desbalance
classes = np.unique(train_df["dx"])
class_weights = compute_class_weight(
    class_weight="balanced", classes=classes, y=train_df["dx"]
)

class_weight_dict = dict(zip(range(len(classes)), class_weights))

print("\nPesos asignados por clase (las clases escasas tendrán mayor peso):")
for label, weight in zip(classes, class_weights):
    print(f"Clase '{label}': {weight:.2f}")

    # 9. Preprocesamiento de Imágenes y Data Augmentation
    import tensorflow as tf
    from tensorflow.keras.preprocessing.image import ImageDataGenerator

    # Tamaño al que redimensionaremos todas las imágenes
    IMG_SIZE = (128, 128)
    BATCH_SIZE = 32

    # Generador para datos de entrenamiento (con aumento de datos para evitar overfitting)
    train_datagen = ImageDataGenerator(
        rescale=1.0 / 255,  # Normalizar píxeles de [0, 255] a [0, 1]
        rotation_range=20,  # Rotar imágenes aleatoriamente
        width_shift_range=0.1,  # Desplazar horizontalmente
        height_shift_range=0.1,  # Desplazar verticalmente
        zoom_range=0.1,  # Zoom aleatorio
        horizontal_flip=True,  # Invertir horizontalmente
        vertical_flip=True,  # Invertir verticalmente
        fill_mode="nearest",
    )

    # Generador para datos de prueba (solo rescale, sin augmentations)
    test_datagen = ImageDataGenerator(rescale=1.0 / 255)

    # Crear generadores desde los DataFrames
    print("\nCargando generador de entrenamiento...")
    train_generator = train_datagen.flow_from_dataframe(
        dataframe=train_df,
        x_col="path",
        y_col="dx",
        target_size=IMG_SIZE,
        batch_size=BATCH_SIZE,
        class_mode="categorical",
        shuffle=True,
    )

    print("\nCargando generador de prueba...")
    test_generator = test_datagen.flow_from_dataframe(
        dataframe=test_df,
        x_col="path",
        y_col="dx",
        target_size=IMG_SIZE,
        batch_size=BATCH_SIZE,
        class_mode="categorical",
        shuffle=False,
    )

    # 10. Construcción del Modelo con Transfer Learning (MobileNetV2)
    from tensorflow.keras.applications import MobileNetV2
    from tensorflow.keras.callbacks import EarlyStopping, ReduceLROnPlateau
    from tensorflow.keras.layers import Dense, Dropout, GlobalAveragePooling2D
    from tensorflow.keras.models import Model

    # Cargar la red base preentrenada en ImageNet sin la capa superior
    base_model = MobileNetV2(
        weights="imagenet", include_top=False, input_shape=(128, 128, 3)
    )

    # Congelar las capas base para no modificar sus pesos iniciales
    base_model.trainable = False

    # Añadir capas personalizadas de clasificación al final
    x = base_model.output
    x = GlobalAveragePooling2D()(x)
    x = Dropout(0.3)(x)  # Para evitar overfitting
    x = Dense(128, activation="relu")(x)
    outputs = Dense(7, activation="softmax")(
        x
    )  # 7 clases de salida con prob. Softmax

    model = Model(inputs=base_model.input, outputs=outputs)

    # Compilar el modelo
    model.compile(
        optimizer="adam", loss="categorical_crossentropy", metrics=["accuracy"]
    )

    model.summary()

    # 11. Callbacks para optimizar el entrenamiento
    callbacks = [
        EarlyStopping(monitor="val_loss", patience=5, restore_best_weights=True),
        ReduceLROnPlateau(
            monitor="val_loss", factor=0.2, patience=2, min_lr=1e-6
        ),
    ]

    # 12. Iniciar Entrenamiento
    print("\n--- Iniciando Entrenamiento del Modelo ---")
    epochs = 15

    history = model.fit(
        train_generator,
        epochs=epochs,
        validation_data=test_generator,
        class_weight=class_weight_dict,
        callbacks=callbacks,
    )

    # Guardar el modelo entrenado
    model.save("modelo_melanoma_abcde.h5")
    print("\n¡Modelo guardado exitosamente como 'modelo_melanoma_abcde.h5'!")

    # 13. Evaluación del Modelo y Matriz de Confusión
    from sklearn.metrics import classification_report, confusion_matrix

    # Reiniciar el generador de prueba para asegurar el orden
    test_generator.reset()

    # Predecir sobre el conjunto de test
    y_pred_probs = model.predict(test_generator)
    y_pred = np.argmax(y_pred_probs, axis=1)
    y_true = test_generator.classes

    # Nombres de las clases en orden
    class_names = list(test_generator.class_indices.keys())

    # Imprimir reporte de clasificación (Precision, Recall, F1-Score)
    print("\n--- Reporte de Clasificación ---")
    print(classification_report(y_true, y_pred, target_names=class_names))

    # Graficar Matriz de Confusión
    cm = confusion_matrix(y_true, y_pred)
    plt.figure(figsize=(10, 8))
    sns.heatmap(
        cm,
        annot=True,
        fmt="d",
        cmap="Blues",
        xticklabels=class_names,
        yticklabels=class_names,
    )
    plt.title("Matriz de Confusión")
    plt.xlabel("Predicción del Modelo")
    plt.ylabel("Clase Real")
    plt.tight_layout()
    plt.show()