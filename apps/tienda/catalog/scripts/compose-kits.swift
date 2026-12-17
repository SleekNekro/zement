// Fotos de los productos que se venden como dos envases juntos (images/envases/*.png, 1200 × 1200
// con fondo transparente), montadas con las fotos de envase de cada componente:
//   - Basis Grob PRO: cubo de Basis Grob 0,6 Aqua Mix + bote de Zement Latex PRO.
//   - Mittel Grob PRO: cubo de Mittel 0,2 Aqua Mix + bote de Zement Latex PRO.
//   - Kit Repair 10 + Latex Flex: cubo de Zement Repair 10 + garrafa de Zement Latex Flex.
// Cada envase se recorta por su contorno (alfa), se escala a su altura relativa (el cubo de 20 kg
// es 1) y se coloca: el primero detrás, a la izquierda; el segundo delante, a la derecha, montado
// un poco sobre el primero. Los dos apoyan en el mismo suelo.
//
// Uso, desde la raíz:  swift apps/tienda/catalog/scripts/compose-kits.swift
// Después, frame-envases.swift (encuadre común) y `pnpm tienda:catalog "<carpeta de fichas>"`.
import CoreGraphics
import Foundation
import ImageIO
import UniformTypeIdentifiers

struct Part {
    let file: String
    let height: Double  // altura relativa al cubo de 20 kg
}

struct Kit {
    let output: String
    let back: Part
    let front: Part
}

// La foto del bote de Latex PRO sale de packaging-photos.mjs (cubo chato de los botes).
let kits = [
    Kit(
        output: "basis-grob-pro--kit-20-8-kg.png",
        back: Part(file: "basis-grob-0-6-aqua-mix--cubo-20-kg.png", height: 1),
        front: Part(file: "zement-latex-pro--bote-8-kg.png", height: 0.62)
    ),
    Kit(
        output: "mittel-grob-pro--kit-20-8-kg.png",
        back: Part(file: "mittel-0-2-aqua-mix--cubo-20-kg.png", height: 1),
        front: Part(file: "zement-latex-pro--bote-8-kg.png", height: 0.62)
    ),
    Kit(
        output: "kit-repair-10-latex-flex--kit-cubo-garrafa.png",
        back: Part(file: "zement-repair-10--cubo-20-kg.png", height: 1),
        front: Part(file: "zement-latex-flex--garrafa-5-l.png", height: 0.8)
    ),
]

let size = 1200
let overlap = 0.12  // parte del ancho del envase de delante que monta sobre el de detrás
let alphaThreshold: UInt8 = 40

let folder = URL(fileURLWithPath: #filePath)
    .deletingLastPathComponent()
    .deletingLastPathComponent()
    .appendingPathComponent("images/envases")

/// Imagen recortada a su contorno (píxeles con alfa por encima del umbral).
func croppedImage(_ name: String) -> CGImage {
    let url = folder.appendingPathComponent(name)
    guard let source = CGImageSourceCreateWithURL(url as CFURL, nil),
        let image = CGImageSourceCreateImageAtIndex(source, 0, nil)
    else { fatalError("No se puede leer \(name)") }

    let width = image.width
    let height = image.height
    var pixels = [UInt8](repeating: 0, count: width * height * 4)
    let context = CGContext(
        data: &pixels, width: width, height: height, bitsPerComponent: 8, bytesPerRow: width * 4,
        space: CGColorSpaceCreateDeviceRGB(),
        bitmapInfo: CGImageAlphaInfo.premultipliedLast.rawValue
    )!
    context.draw(image, in: CGRect(x: 0, y: 0, width: width, height: height))

    var minX = width, minY = height, maxX = -1, maxY = -1
    for y in 0..<height {
        for x in 0..<width where pixels[(y * width + x) * 4 + 3] > alphaThreshold {
            minX = min(minX, x)
            maxX = max(maxX, x)
            minY = min(minY, y)
            maxY = max(maxY, y)
        }
    }
    guard maxX >= 0 else { fatalError("\(name) está vacía") }
    let rect = CGRect(x: minX, y: minY, width: maxX - minX + 1, height: maxY - minY + 1)
    return image.cropping(to: rect)!
}

for kit in kits {
    let back = croppedImage(kit.back.file)
    let front = croppedImage(kit.front.file)

    // Tamaños en una unidad común (alto del de detrás = 1) y escala para que quepan en el lienzo.
    let backSize = CGSize(width: Double(back.width) / Double(back.height), height: kit.back.height)
    let frontRatio = Double(front.width) / Double(front.height)
    let frontSize = CGSize(width: frontRatio * kit.front.height, height: kit.front.height)
    let totalWidth = backSize.width + frontSize.width * (1 - overlap)
    let scale = Double(size) * 0.9 / max(totalWidth, backSize.height)

    let context = CGContext(
        data: nil, width: size, height: size, bitsPerComponent: 8, bytesPerRow: 0,
        space: CGColorSpaceCreateDeviceRGB(),
        bitmapInfo: CGImageAlphaInfo.premultipliedLast.rawValue
    )!
    context.interpolationQuality = .high

    let left = (Double(size) - totalWidth * scale) / 2
    let floor = Double(size) * 0.05
    let backRect = CGRect(
        x: left, y: floor, width: backSize.width * scale, height: backSize.height * scale)
    let frontRect = CGRect(
        x: backRect.maxX - frontSize.width * scale * overlap, y: floor,
        width: frontSize.width * scale, height: frontSize.height * scale)
    context.draw(back, in: backRect)
    context.draw(front, in: frontRect)

    let url = folder.appendingPathComponent(kit.output)
    let destination = CGImageDestinationCreateWithURL(
        url as CFURL, UTType.png.identifier as CFString, 1, nil)!
    CGImageDestinationAddImage(destination, context.makeImage()!, nil)
    CGImageDestinationFinalize(destination)
    print("✓ \(kit.output)")
}
