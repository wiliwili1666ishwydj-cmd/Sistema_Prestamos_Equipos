import { describe, it, expect } from 'vitest'
import { requisitosContrasena, fechasValidas, etiqueta } from '../src/utils/validacion'

describe('Utilidades de validación del frontend', () => {
  it('valida los cinco requisitos de contraseña segura', () => {
    const debil = requisitosContrasena('abc')
    expect(debil.every((r) => r.cumple)).toBe(false)

    const fuerte = requisitosContrasena('Segura#2026')
    expect(fuerte).toHaveLength(5)
    expect(fuerte.every((r) => r.cumple)).toBe(true)
  })

  it('valida rangos de fechas correctamente', () => {
    expect(fechasValidas('2026-12-01', '2026-12-01')).toBe(true)
    expect(fechasValidas('2026-12-01', '2026-12-05')).toBe(true)
    expect(fechasValidas('2026-12-05', '2026-12-01')).toBe(false)
    expect(fechasValidas('', '2026-12-05')).toBe(false)
  })

  it('genera etiquetas legibles para entidades', () => {
    expect(etiqueta({ nombre: 'Ana', apellidos: 'Pérez' })).toBe('Ana Pérez')
    expect(etiqueta({ nombre_carrera: 'Sistemas' })).toBe('Sistemas')
    expect(etiqueta({ folio: 'SOL-001' })).toBe('SOL-001')
  })
})
