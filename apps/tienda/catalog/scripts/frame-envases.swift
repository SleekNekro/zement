// Encuadre común de las fotos de envase (images/envases/*.png, 1200 × 1200 con fondo transparente).
//
// Las fotos llegan a tamaño relativo real: un cubo de 5 kg sale más pequeño que uno de 20 kg. Está
// bien dentro de un producto (al cambiar de envase se ve que es más pequeño), pero en el listado un
// producto que solo se vende en 5 kg quedaba diminuto al lado de los de 20 kg, y los kits anchos
// flotaban en el centro mientras los cubos apoyaban abajo. Regla:
//   - Por producto (lo que va antes de «--» en el nombre), su envase más grande llena la caja común
//     (88 % del alto o del ancho, lo que llegue antes); los demás envases y colores del mismo
//     producto se escalan igual, así conservan su tamaño relativo.
//   - Todos apoyan en el mismo suelo (6 % desde abajo) y van centrados en horizontal.
//   - Los productos de `sameTallest` comparten su envase más alto (el saco de 20 kg de los kits
//     Dune 2K y Dune 3K): ese envase sale a la misma altura en todas sus fotos, aunque un kit lleve
//     más envases al lado y por eso sea más ancho. Manda el que menos sitio deja.
// Es idempotente: pasarlo dos veces deja las fotos igual.
//
// Uso, desde la raíz:  swift apps/tienda/catalog/scripts/frame-envases.swift [clave…]
// Después, `pnpm tienda:catalog "<carpeta de fichas>"` las sube a la tienda.
import CoreGraphics
import Foundation
import ImageIO
import UniformTypeIdentifiers

let boxRatio = 0.88
let floorRatio = 0.06
let alphaThreshold: UInt8 = 40
let sameTallest: [[String]] = [["zement-dune", "zement-dune-3k"]]
// Envases más anchos que altos que, llenando la caja a lo ancho, se verían más grandes que un cubo
// de 20 kg: su alto no pasa de esa fracción de la caja (el bote de 8 kg de Zement Latex PRO, como
// en la foto del kit PRO, en compose-kits.swift).
let maxHeight: [String: Double] = ["zement-latex-pro": 0.62]

let folder = URL(fileURLWithPath: #filePath)
    .deletingLastPathComponent()
    .deletingLastPathComponent()
    .appendingPathComponent("images/envases")

struct Photo {
    let url: URL
    let image: CGImage
    let bounds: CGRect  // recorte del envase, en píxeles con origen arriba a la izquierda
}

func loadPhoto(_ url: URL) -> Photo? {
    guard let source = CGImageSourceCreateWithURL(url as CFURL, nil),
        let image = CGImageSourceCreateImageAtIndex(source, 0, nil)
    else { return nil }

    let width = image.width
    let height = image.height
    var pixels = [UInt8](repeating: 0, count: width * height * 4)
    let drawn = pixels.withUnsafeMutableBytes { buffer -> Bool in
        guard
            let context = CGContext(
                data: buffer.baseAddress, width: width, height: height, bitsPerComponent: 8,
                bytesPerRow: width * 4, space: CGColorSpaceCreateDeviceRGB(),
                bitmapInfo: CGImageAlphaInfo.premultipliedLast.rawValue)
        else { return false }
        context.draw(image, in: CGRect(x: 0, y: 0, width: width, height: height))
        return true
    }
    guard drawn else { return nil }

    var minX = width, maxX = -1, minY = height, maxY = -1
    for y in 0..<height {
        for x in 0..<width where pixels[(y * width + x) * 4 + 3] > alphaThreshold {
            minX = min(minX, x)
            maxX = max(maxX, x)
            minY = min(minY, y)
            maxY = max(maxY, y)
        }
    }
    guard maxX >= minX else { return nil }

    let bounds = CGRect(x: minX, y: minY, width: maxX - minX + 1, height: maxY - minY + 1)
    return Photo(url: url, image: image, bounds: bounds)
}

func save(_ photo: Photo, scale: Double) throws {
    let size = Double(photo.image.width)
    guard let crop = photo.image.cropping(to: photo.bounds),
        let context = CGContext(
            data: nil, width: photo.image.width, height: photo.image.height, bitsPerComponent: 8,
            bytesPerRow: 0, space: CGColorSpace(name: CGColorSpace.sRGB)!,
            bitmapInfo: CGImageAlphaInfo.premultipliedLast.rawValue)
    else { throw NSError(domain: "frame-envases", code: 1) }

    let width = photo.bounds.width * scale
    let height = photo.bounds.height * scale
    // CoreGraphics dibuja con el origen abajo: el suelo es la distancia desde abajo.
    let target = CGRect(x: (size - width) / 2, y: size * floorRatio, width: width, height: height)
    context.interpolationQuality = .high
    context.draw(crop, in: target)

    guard let output = context.makeImage(),
        let destination = CGImageDestinationCreateWithURL(
            photo.url as CFURL, UTType.png.identifier as CFString, 1, nil)
    else { throw NSError(domain: "frame-envases", code: 2) }
    CGImageDestinationAddImage(destination, output, nil)
    guard CGImageDestinationFinalize(destination) else {
        throw NSError(domain: "frame-envases", code: 3)
    }
}

// Si se pide un producto de `sameTallest`, entran también los demás de su lista.
var only = Set(CommandLine.arguments.dropFirst())
for linked in sameTallest where !only.isDisjoint(with: linked) {
    only.formUnion(linked)
}
let files = try FileManager.default.contentsOfDirectory(at: folder, includingPropertiesForKeys: nil)
    .filter { $0.pathExtension == "png" }
    .sorted { $0.lastPathComponent < $1.lastPathComponent }

var groups: [String: [Photo]] = [:]
for url in files {
    let key = url.deletingPathExtension().lastPathComponent.components(separatedBy: "--")[0]
    if !only.isEmpty && !only.contains(key) { continue }
    guard let photo = loadPhoto(url) else {
        print("  · \(url.lastPathComponent): no se puede leer o está vacía")
        continue
    }
    groups[key, default: []].append(photo)
}

// El envase que antes toca la caja manda: su escala vale para todo el producto.
var scales: [String: Double] = [:]
for (key, photos) in groups {
    let box = Double(photos[0].image.width) * boxRatio
    scales[key] = photos.map { min(box / $0.bounds.width, box / $0.bounds.height) }.min()!
}

for (key, ratio) in maxHeight {
    guard let photos = groups[key] else { continue }
    let box = Double(photos[0].image.width) * boxRatio
    scales[key] = min(scales[key]!, box * ratio / photos.map { $0.bounds.height }.max()!)
}

// Mismo envase más alto: todos a la altura del más bajo, para no salirse de la caja.
func tallest(_ key: String) -> Double {
    groups[key]!.map { $0.bounds.height }.max()! * scales[key]!
}
for linked in sameTallest {
    let keys = linked.filter { groups[$0] != nil }
    guard let target = keys.map(tallest).min() else { continue }
    for key in keys {
        scales[key]! *= target / tallest(key)
    }
}

for key in groups.keys.sorted() {
    let photos = groups[key]!
    let scale = scales[key]!
    for photo in photos {
        try save(photo, scale: scale)
    }
    print(String(format: "%@: %d foto(s), escala %.2f", key, photos.count, scale))
}
