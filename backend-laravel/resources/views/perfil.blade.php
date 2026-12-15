<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conocerte - MELASCAN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .card { border-radius: 20px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .header-red { background-color: #d32f2f; color: white; border-radius: 20px 20px 0 0; padding: 20px; text-align: center; }
        .btn-red { background-color: #d32f2f; color: white; border-radius: 10px; font-weight: bold; width: 100%; }
        .btn-red:hover { background-color: #b71c1c; color: white; }

        /* Estilos de las tarjetas interactivas de fototipos */
        .phototype-card {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            background-color: #ffffff;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            min-height: 85px;
            color: #495057;
            text-align: center;
        }

        .phototype-card:hover {
            border-color: #dc3545;
            background-color: #fff8f8;
        }

        /* Efecto activo al seleccionar la opción */
        .btn-check:checked + .phototype-card {
            border-color: #dc3545 !important;
            background-color: #fdf2f2 !important;
            color: #dc3545 !important;
            box-shadow: 0 0.125rem 0.25rem rgba(220, 53, 69, 0.2) !important;
        }

        .color-sample {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
            flex-shrink: 0;
        }

        .extra-small {
            font-size: 0.70rem;
            line-height: 1.1;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="card">
                    <div class="header-red">
                        <h3>Queremos conocer más de ti</h3>
                        <p class="mb-0">Datos necesarios para el análisis de riesgo contextual</p>
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('perfil.store') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nombre Completo</label>
                                <input type="text" name="nombre_completo" class="form-control" placeholder="Ej. Josue Huanca" required>
                            </div>
                            <div class="row mb-3">
                                <div class="col">
                                    <label class="form-label fw-semibold">Edad</label>
                                    <input type="number" name="edad" class="form-control" placeholder="25" required>
                                </div>
                                <div class="col">
                                    <label class="form-label fw-semibold">Donde nació</label>
                                    <input type="text" name="donde_nacio" class="form-control" placeholder="Ciudad / País" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Ubicación Actual (Cochabamba)</label>
                                <input type="text" name="ubicacion_actual" class="form-control" placeholder="Ej. Zona Norte / OTB Las Cuadras" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">¿Mediante qué plataforma nos conoció?</label>
                                <select name="plataforma" class="form-select">
                                    <option value="WhatsApp">WhatsApp / Redes Sociales</option>
                                    <option value="Amigo">Un amigo</option>
                                    <option value="Publicidad">Publicidad</option>
                                </select>
                            </div>

                            <!-- Sección 1: Color de Cabello -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold d-block">Color de Cabello</label>
                                <div class="row g-2">
                                    <div class="col-6 col-sm-3">
                                        <input type="radio" class="btn-check" name="color_cabello" id="cabello_negro" value="Negro" autocomplete="off" checked required>
                                        <label class="phototype-card d-flex flex-column align-items-center justify-content-center p-2 h-100" for="cabello_negro">
                                            <span class="color-sample mb-2" style="background-color: #1A1A1A;"></span>
                                            <span class="fw-semibold small">Negro</span>
                                        </label>
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <input type="radio" class="btn-check" name="color_cabello" id="cabello_castano" value="Castaño" autocomplete="off" required>
                                        <label class="phototype-card d-flex flex-column align-items-center justify-content-center p-2 h-100" for="cabello_castano">
                                            <span class="color-sample mb-2" style="background-color: #4A2E1B;"></span>
                                            <span class="fw-semibold small">Castaño</span>
                                        </label>
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <input type="radio" class="btn-check" name="color_cabello" id="cabello_rubio" value="Rubio / Pelirrojo" autocomplete="off" required>
                                        <label class="phototype-card d-flex flex-column align-items-center justify-content-center p-2 h-100" for="cabello_rubio">
                                            <span class="color-sample mb-2" style="background: linear-gradient(135deg, #D4A359 50%, #B84A28 50%);"></span>
                                            <span class="fw-semibold small">Rubio / Pelirrojo</span>
                                        </label>
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <input type="radio" class="btn-check" name="color_cabello" id="cabello_cano" value="Cano / Gris" autocomplete="off" required>
                                        <label class="phototype-card d-flex flex-column align-items-center justify-content-center p-2 h-100" for="cabello_cano">
                                            <span class="color-sample mb-2" style="background-color: #9E9E9E;"></span>
                                            <span class="fw-semibold small">Cano / Gris</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Sección 2: Tono de Piel (Fototipo de Fitzpatrick) -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold d-block">Tono de Piel (Fototipo de Fitzpatrick)</label>
                                <div class="row g-2">
                                    <div class="col-6 col-sm-3">
                                        <input type="radio" class="btn-check" name="color_piel" id="piel_muy_clara" value="Muy Clara" autocomplete="off" required>
                                        <label class="phototype-card d-flex flex-column align-items-center justify-content-center p-2 h-100" for="piel_muy_clara">
                                            <span class="color-sample mb-2" style="background-color: #FDF0E6; border: 1px solid #e0e0e0;"></span>
                                            <span class="fw-semibold small">Muy Clara</span>
                                            <span class="text-muted extra-small">Alta sensibilidad</span>
                                        </label>
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <input type="radio" class="btn-check" name="color_piel" id="piel_triguena" value="Trigueña" autocomplete="off" required>
                                        <label class="phototype-card d-flex flex-column align-items-center justify-content-center p-2 h-100" for="piel_triguena">
                                            <span class="color-sample mb-2" style="background-color: #F3D3B8;"></span>
                                            <span class="fw-semibold small">Trigueña</span>
                                        </label>
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <input type="radio" class="btn-check" name="color_piel" id="piel_morena" value="Morena" autocomplete="off" required>
                                        <label class="phototype-card d-flex flex-column align-items-center justify-content-center p-2 h-100" for="piel_morena">
                                            <span class="color-sample mb-2" style="background-color: #C68642;"></span>
                                            <span class="fw-semibold small">Morena</span>
                                        </label>
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <input type="radio" class="btn-check" name="color_piel" id="piel_oscura" value="Oscura" autocomplete="off" required>
                                        <label class="phototype-card d-flex flex-column align-items-center justify-content-center p-2 h-100" for="piel_oscura">
                                            <span class="color-sample mb-2" style="background-color: #8D5524;"></span>
                                            <span class="fw-semibold small">Oscura</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-red mt-3">FINALIZAR Y ENTRAR AL PANEL</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>