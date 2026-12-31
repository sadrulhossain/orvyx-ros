<?php

namespace App\Enums;

/** Kinds of work a section or an order stage does; labels are in config/process_templates.php. */
enum StageType: string
{
    case Cutting = 'cutting';
    case SubAssembly = 'sub_assembly';
    case Sewing = 'sewing';
    case Processing = 'processing';
    case Quality = 'quality';
    case Finishing = 'finishing';
    case Packing = 'packing';
}
