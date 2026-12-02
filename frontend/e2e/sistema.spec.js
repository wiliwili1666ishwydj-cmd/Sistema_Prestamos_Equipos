import { test, expect } from '@playwright/test'
import { readFileSync } from 'node:fs'
import { resolve, dirname } from 'node:path'
import { fileURLToPath } from 'node:url'

const __dirname = dirname(fileURLToPath(import.meta.url))
const creds = JSON.parse(
  readFileSync(resolve(__dirname, '../../backend/writable/demo-credentials.json'), 'utf8')
)

async function login(page, usuario) {
  await page.goto('/login')
  await page.fill('#usuario', usuario)
  await page.fill('#contrasena', creds[usuario])
  await page.click('button[type="submit"]')
  await expect(page).toHaveURL(/\/$/)
  await expect(page.locator('.user-box')).toBeVisible()
}

test.describe('Sistema Web de Gestión de Préstamos de Equipo Tecnológico', () => {
  test('RF-01: rechaza credenciales inválidas sin recargar y permite acceso a los 4 roles', async ({ page }) => {
    const errors = []
    page.on('pageerror', (e) => errors.push(e.message))

    await page.goto('/login')
    await page.fill('#usuario', 'admin')
    await page.fill('#contrasena', 'ClaveIncorrecta#99')
    await page.click('button[type="submit"]')
    await expect(page.locator('.alert-danger')).toContainText(/incorrect/i)
    await expect(page).toHaveURL(/\/login$/)

    // Probar los 4 roles y sus menús diferenciados
    for (const [user, expectedRole, mustHave, mustNotHave] of [
      ['admin', 'Administrador', ['Usuarios', 'Inventario', 'Alumnos', 'Reportes'], []],
      ['encargado', 'Encargado', ['Solicitudes', 'Préstamos y devoluciones', 'Incidencias', 'Reportes'], ['Alumnos', 'Carreras']],
      ['alumno', 'Alumno', ['Disponibilidad', 'Solicitudes', 'Historial'], ['Usuarios', 'Reportes']],
      ['docente', 'Docente', ['Disponibilidad', 'Solicitudes', 'Historial'], ['Usuarios', 'Reportes']],
    ]) {
      await login(page, user)
      await expect(page.locator('.user-box small')).toHaveText(expectedRole)
      for (const link of mustHave) {
        await expect(page.locator('.sidebar nav')).toContainText(link)
      }
      for (const hidden of mustNotHave) {
        await expect(page.locator('.sidebar nav')).not.toContainText(hidden)
      }
      await page.click('button[aria-label="Cerrar sesión"]')
      await expect(page).toHaveURL(/\/login$/)
    }

    expect(errors).toEqual([])
  })

  test('Dashboard con Chart.js, DataTables, Disponibilidad, Incidencias/Evidencias y Reportes PDF/Excel', async ({ page }) => {
    const errors = []
    const serverErrors = []
    page.on('pageerror', (e) => errors.push(e.message))
    page.on('response', (res) => {
      if (res.status() >= 500) serverErrors.push(`${res.status()} ${res.url()}`)
    })

    await login(page, 'admin')

    // Dashboard con indicadores reales y gráficas Chart.js
    await expect(page.locator('.stat-card').first()).toBeVisible()
    expect(await page.locator('.stat-card').count()).toBeGreaterThanOrEqual(8)
    await expect(page.locator('canvas').first()).toBeVisible()
    expect(await page.locator('canvas').count()).toBeGreaterThanOrEqual(4)

    // Catálogo de equipos con DataTables funcionando
    await page.click('.sidebar nav a[href="/equipos"]')
    await expect(page.locator('h1')).toHaveText('Inventario de equipos')
    await expect(page.locator('table.dataTable tbody tr').first()).toBeVisible()
    await page.fill('input[type="search"]', 'EQ-TEC-0001')
    await expect(page.locator('table.dataTable tbody')).toContainText('EQ-TEC-0001')

    // Disponibilidad con filtros y periodo
    await page.click('.sidebar nav a[href="/disponibilidad"]')
    await expect(page.locator('.equipment-card').first()).toBeVisible()
    await page.fill('#buscar', 'Laptop')
    await page.click('button:has-text("Consultar")')
    await expect(page.locator('.equipment-card').first()).toContainText('Laptop')

    // Incidencias y vista de Evidencias (incluye imagen PNG inline y PDF)
    await page.click('.sidebar nav a[href="/incidencias"]')
    await expect(page.locator('table.dataTable tbody tr').first()).toBeVisible()
    await page.goto('/incidencias/4/evidencias')
    await expect(page.locator('h1')).toContainText('Evidencias de incidencia #4')
    await expect(page.locator('img.evidence-preview')).toBeVisible()

    // Reportes con filtros y descargas reales PDF y Excel
    await page.click('.sidebar nav a[href="/reportes"]')
    await expect(page.locator('h1')).toHaveText('Reportes')
    await expect(page.locator('table.dataTable tbody tr').first()).toBeVisible()

    const [pdfDownload] = await Promise.all([
      page.waitForEvent('download'),
      page.click('button:has-text("PDF")'),
    ])
    expect(pdfDownload.suggestedFilename()).toMatch(/\.pdf$/)

    const [xlsxDownload] = await Promise.all([
      page.waitForEvent('download'),
      page.click('button:has-text("Excel")'),
    ])
    expect(xlsxDownload.suggestedFilename()).toMatch(/\.xlsx$/)

    // Modal de formulario y SweetAlert2 en Solicitudes (cancelando para no alterar datos demo)
    await page.click('.sidebar nav a[href="/solicitudes"]')
    await expect(page.locator('h1')).toHaveText('Solicitudes de préstamo')
    await page.click('button:has-text("Nueva solicitud")')
    await expect(page.locator('.modal-panel')).toBeVisible()
    await page.fill('#motivo', 'Prueba visual modal y SweetAlert2')
    await page.locator('.picker-item').first().click()
    await expect(page.locator('.selected-chip')).toHaveCount(1)
    await page.click('.modal-panel button:has-text("Guardar")')
    await expect(page.locator('.swal2-popup')).toBeVisible()
    await page.click('.swal2-cancel')
    await page.click('.modal-panel button:has-text("Cancelar")')

    expect(errors).toEqual([])
    expect(serverErrors).toEqual([])
  })

  test('Diseño responsivo en móvil (390x844) y aplicación unificada servida desde CodeIgniter (:8080)', async ({ page }) => {
    const errors = []
    page.on('pageerror', (e) => errors.push(e.message))

    await page.setViewportSize({ width: 390, height: 844 })
    await login(page, 'alumno')

    // Menú hamburguesa visible en móvil y abre drawer lateral
    await expect(page.locator('.mobile-menu')).toBeVisible()
    await page.click('.mobile-menu')
    await expect(page.locator('.sidebar.open')).toBeVisible()
    await page.click('.sidebar nav a[href="/disponibilidad"]')
    await expect(page.locator('h1')).toHaveText('Disponibilidad')

    // Sin desbordamiento horizontal del viewport
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
    expect(overflow).toBeLessThanOrEqual(4)

    // Verificar aplicación compilada servida directamente desde CodeIgniter en http://127.0.0.1:8080
    await page.goto('http://127.0.0.1:8080/disponibilidad')
    await expect(page.locator('#app')).toBeVisible()
    await expect(page.locator('body')).toContainText(/Disponibilidad|Inicia sesión/)

    expect(errors).toEqual([])
  })
})
