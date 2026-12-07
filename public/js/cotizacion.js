/*
 * Comportamiento del componente de cotización (sin librerías).
 * - Valida en el navegador con las MISMAS reglas que el servidor (el servidor vuelve a validar).
 * - Maneja los estados: vacio | error | cargando | exito.
 * - No conoce credenciales ni tokens: solo habla con api/cotizar.php.
 */
(function () {
  "use strict";

  var TIEMPO_MAXIMO_MS = 45000;

  var REGLAS = {
    nombres: function (v) { return /^\p{L}+(?: \p{L}+)*$/u.test(v) && v.length <= 60 || "Escribe tus nombres usando solo letras y espacios."; },
    apellidos: function (v) { return /^\p{L}+(?: \p{L}+)*$/u.test(v) && v.length <= 60 || "Escribe tus apellidos usando solo letras y espacios."; },
    tipo_documento: function (v) { return ["CC", "CE", "PA"].indexOf(v) !== -1 || "Selecciona el tipo de documento."; },
    numero_documento: function (v) { return /^\d{6,12}$/.test(v) || "El número de documento debe tener entre 6 y 12 dígitos."; },
    correo: function (v) { return v.length <= 254 && /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || "Escribe un correo válido, por ejemplo nombre@correo.com."; },
    celular: function (v) { return /^3\d{9}$/.test(v) || "El celular debe tener 10 dígitos y empezar por 3."; },
    ciudad: function (v) { return v !== "" || "Selecciona una ciudad de la lista."; },
    valor_inmueble: function (v) {
      var n = Number(v.replace(/\D/g, ""));
      return n >= 50000000 && n <= 3000000000 || "El valor debe estar entre $50.000.000 y $3.000.000.000.";
    },
    autorizacion: function (v, el) { return el.checked || "Debes autorizar el tratamiento de tus datos para continuar."; }
  };

  function limpiar(v) { return String(v || "").replace(/\s+/g, " ").trim(); }

  function iniciar(raiz) {
    var form = raiz.querySelector("form");
    var boton = form.querySelector(".boton");
    var textoBoton = boton.querySelector(".boton__texto");
    var alerta = raiz.querySelector(".cotizacion__alerta");
    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute("content");
    var enviando = false;

    // ---------- Ayudas de escritura ----------
    ["numero_documento", "celular"].forEach(function (n) {
      form.elements[n].addEventListener("input", function () { this.value = this.value.replace(/\D/g, ""); });
    });
    form.elements.valor_inmueble.addEventListener("input", function () {
      var digitos = this.value.replace(/\D/g, "").slice(0, 10);
      this.value = digitos ? "$ " + Number(digitos).toLocaleString("es-CO") : "";
    });

    // ---------- Validación ----------
    function validarCampo(nombre) {
      var el = form.elements[nombre];
      var resultado = REGLAS[nombre](limpiar(el.value), el);
      mostrarErrorCampo(nombre, resultado === true ? "" : resultado);
      return resultado === true;
    }

    function mostrarErrorCampo(nombre, mensaje) {
      var el = form.elements[nombre];
      var error = raiz.querySelector("#" + nombre + "-error");
      el.setAttribute("aria-invalid", mensaje ? "true" : "false");
      error.textContent = mensaje;
      error.hidden = !mensaje;
    }

    Object.keys(REGLAS).forEach(function (nombre) {
      var el = form.elements[nombre];
      el.addEventListener(el.type === "checkbox" || el.tagName === "SELECT" ? "change" : "blur", function () { validarCampo(nombre); });
    });

    // ---------- Estados ----------
    function estado(nuevo) {
      raiz.setAttribute("data-estado", nuevo);
      var cargando = nuevo === "cargando";
      boton.disabled = cargando;
      raiz.querySelector(".cotizacion__cargando").hidden = !cargando;
      if (cargando) textoBoton.textContent = "Procesando…";
      form.hidden = nuevo === "exito";
      raiz.querySelector(".cotizacion__exito").hidden = nuevo !== "exito";
    }

    function mostrarAlerta(mensaje, referencia) {
      alerta.querySelector(".cotizacion__alerta-texto").textContent = mensaje;
      var ref = alerta.querySelector(".cotizacion__alerta-ref");
      ref.textContent = referencia ? "Referencia de tu cotización: " + referencia : "";
      ref.hidden = !referencia;
      alerta.hidden = false;
      alerta.scrollIntoView({ behavior: "smooth", block: "center" });
    }

    function ocultarAlerta() { alerta.hidden = true; }

    // ---------- Envío ----------
    function datosFormulario() {
      var url = new URLSearchParams(window.location.search);
      return {
        nombres: limpiar(form.elements.nombres.value),
        apellidos: limpiar(form.elements.apellidos.value),
        tipo_documento: form.elements.tipo_documento.value,
        numero_documento: limpiar(form.elements.numero_documento.value),
        correo: limpiar(form.elements.correo.value).toLowerCase(),
        celular: limpiar(form.elements.celular.value),
        ciudad: form.elements.ciudad.value,
        valor_inmueble: form.elements.valor_inmueble.value.replace(/\D/g, ""),
        autorizacion: form.elements.autorizacion.checked,
        marca: form.elements.marca.value,
        utm_source: url.get("utm_source") || "",
        utm_medium: url.get("utm_medium") || "",
        utm_campaign: url.get("utm_campaign") || ""
      };
    }

    form.addEventListener("submit", function (ev) {
      ev.preventDefault();
      if (enviando) return;   // evita doble clic
      ocultarAlerta();

      var invalidos = Object.keys(REGLAS).filter(function (n) { return !validarCampo(n); });
      if (invalidos.length) {
        estado("error");
        mostrarAlerta("Revisa los campos marcados.");
        form.elements[invalidos[0]].focus();
        return;
      }

      enviando = true;
      estado("cargando");

      var control = new AbortController();
      var temporizador = setTimeout(function () { control.abort(); }, TIEMPO_MAXIMO_MS);

      fetch(raiz.getAttribute("data-endpoint"), {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
        body: JSON.stringify(datosFormulario()),
        credentials: "same-origin",
        signal: control.signal
      })
        .then(function (res) { return res.json().catch(function () { return { ok: false, codigo: "respuesta_invalida" }; }); })
        .then(manejarRespuesta)
        .catch(function () {
          // Sin conexión o tiempo agotado: los datos siguen en el formulario para reintentar.
          fallo("No pudimos comunicarnos con nuestro sistema. Revisa tu conexión e inténtalo de nuevo; no tendrás que escribir tus datos otra vez.");
        })
        .finally(function () { clearTimeout(temporizador); enviando = false; });
    });

    function manejarRespuesta(r) {
      if (r.ok && r.payment_url) {
        var link = raiz.querySelector("[data-link-pago]");
        link.href = r.payment_url;
        estado("exito");
        setTimeout(function () { window.location.assign(r.payment_url); }, 1500);
        return;
      }

      if (r.codigo === "datos_invalidos" && r.errores) {
        Object.keys(r.errores).forEach(function (n) { if (form.elements[n]) mostrarErrorCampo(n, r.errores[n]); });
        fallo(r.mensaje || "Revisa los campos marcados.");
        return;
      }

      fallo(r.mensaje || "Tuvimos un problema inesperado. Inténtalo de nuevo en unos minutos.", r.referencia, r.reintentar);
    }

    function fallo(mensaje, referencia, reintentar) {
      estado("error");
      textoBoton.textContent = reintentar === false ? "Cotizar y pagar" : "Intentar de nuevo";
      mostrarAlerta(mensaje, referencia);
    }
  }

  document.querySelectorAll("[data-cotizacion]").forEach(iniciar);
})();
