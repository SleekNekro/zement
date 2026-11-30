import Foundation
import CoreImage
import ImageIO
import UniformTypeIdentifiers
// uso: limpias <foto> <dir_zonas> <ancho_salida>
// Por cada máscara <id>.png de dir_zonas crea <id>-limpia.jpg: la foto con todo lo que queda fuera de la
// superficie rellenado con su propio color (convolución normalizada a varias escalas, de grande a fina),
// para que al ampliar la imagen dentro de la máscara no entren trozos de otros objetos.
let a = CommandLine.arguments
let photo = CIImage(contentsOf: URL(fileURLWithPath: a[1]))!
let ext = photo.extent
let ctx = CIContext(options: [.workingColorSpace: CGColorSpace(name: CGColorSpace.sRGB)!])
let ids = ["pared-izquierda", "pared-piedra", "pared-derecha", "suelo"]
let OW = Double(a[3])!
for id in ids {
  // Máscara (alfa del PNG) llevada al tamaño de la foto, como imagen en gris.
  let raw = CIImage(contentsOf: URL(fileURLWithPath: "\(a[2])/\(id).png"))!
  let sx = ext.width / raw.extent.width, sy = ext.height / raw.extent.height
  let alpha = raw.transformed(by: CGAffineTransform(scaleX: sx, y: sy))
    .applyingFilter("CIColorMatrix", parameters: ["inputRVector": CIVector(x: 0, y: 0, z: 0, w: 1), "inputGVector": CIVector(x: 0, y: 0, z: 0, w: 1), "inputBVector": CIVector(x: 0, y: 0, z: 0, w: 1), "inputAVector": CIVector(x: 0, y: 0, z: 0, w: 0), "inputBiasVector": CIVector(x: 0, y: 0, z: 0, w: 1)])
    .cropped(to: ext)
  // Solo píxeles bien dentro de la superficie como fuente del relleno.
  let core = alpha.applyingFilter("CIMorphologyMinimum", parameters: ["inputRadius": 3]).cropped(to: ext)
  let masked = photo.applyingFilter("CIMultiplyCompositing", parameters: [kCIInputBackgroundImageKey: core]).cropped(to: ext)
  var fill: CIImage? = nil
  for sigma in [160.0, 64, 24, 8, 3] {
    let num = masked.clampedToExtent().applyingGaussianBlur(sigma: sigma).cropped(to: ext)
    let den = core.clampedToExtent().applyingGaussianBlur(sigma: sigma).cropped(to: ext)
    let est = num.applyingFilter("CIDivideBlendMode", parameters: [kCIInputBackgroundImageKey: num, kCIInputImageKey: den.applyingFilter("CIColorClamp", parameters: ["inputMinComponents": CIVector(x: 0.0005, y: 0.0005, z: 0.0005, w: 1)])]).cropped(to: ext)
    // Peso de esta escala: donde hay suficiente superficie cerca (den alto), se fía de la escala fina.
    let weight = den.applyingFilter("CIColorMatrix", parameters: ["inputRVector": CIVector(x: 4, y: 0, z: 0, w: 0), "inputGVector": CIVector(x: 4, y: 0, z: 0, w: 0), "inputBVector": CIVector(x: 4, y: 0, z: 0, w: 0), "inputAVector": CIVector(x: 0, y: 0, z: 0, w: 1)]).applyingFilter("CIColorClamp").cropped(to: ext)
    fill = fill == nil ? est : est.applyingFilter("CIBlendWithMask", parameters: [kCIInputBackgroundImageKey: fill!, kCIInputMaskImageKey: weight]).cropped(to: ext)
  }
  let clean = photo.applyingFilter("CIBlendWithMask", parameters: [kCIInputBackgroundImageKey: fill!, kCIInputMaskImageKey: core]).cropped(to: ext)
  let scale = OW / ext.width
  let out = clean.transformed(by: CGAffineTransform(scaleX: scale, y: scale))
  let cg = ctx.createCGImage(out, from: out.extent.integral, format: .RGBA8, colorSpace: CGColorSpace(name: CGColorSpace.sRGB)!)!
  let dst = CGImageDestinationCreateWithURL(URL(fileURLWithPath: "\(a[2])/\(id)-limpia.jpg") as CFURL, UTType.jpeg.identifier as CFString, 1, nil)!
  CGImageDestinationAddImage(dst, cg, [kCGImageDestinationLossyCompressionQuality: 0.82] as CFDictionary)
  CGImageDestinationFinalize(dst)
  print(id, "ok", cg.width, "x", cg.height)
}
