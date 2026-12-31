<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Old creator page addresses, and the creator each one belongs to now. */
return new class extends Migration
{
    /** Duplicates merged before redirects existed, matched by hand from the activity log, handles and bios. */
    private const MERGED = [
        'amel-ben-hamouda' => 'nouha-ben-hammouda',
        'aproko-doctor-dr-chinonso-egemba' => 'aproko-doctor',
        'asma-mto-asma' => 'asma-comedian',
        'asma-reyumoi' => 'asma-comedian',
        'biniyam-getachew' => 'idunay',
        'choicee' => 'choicee-tumbay',
        'dauglas-fyp' => 'douglas-osiemo',
        'davido-adeleke' => 'davido',
        'dennis-ombachi' => 'denis-ombachi',
        'georgeambangile' => 'george-ambangile',
        'gnakowarawara' => 'gnako-warawara',
        'habeeb-hamzat-adelaja' => 'peller',
        'hearts-adventurer' => 'kwinniie',
        'ify-mogekwu' => 'hammed-junior',
        'inaara' => 'janeth',
        'isaac-se-warrak-young-15' => 'isaac-s-e-warrak',
        'khabane-lame' => 'serigne-boye',
        'liberia-beauty-guru' => 'choicee-tumbay',
        'linda-christine' => 'linda-xtine',
        'mrs-matovu' => 'nadia-matovu',
        'nasser-kizito' => 'rowan-melody',
        'neil-tech-tuts' => 'neiltechtuts',
        'ngone-josyane' => 'josy-jolie',
        'ombachi-dennis' => 'denis-ombachi',
        'professor-jay-tz' => 'professorjaytz',
        'reginald-b-morris' => 'tribeau-brown',
        'sabinus-mr-funny' => 'sabinus',
        'saloua' => 'saloua-morabit',
        'sheilah-carol-gashumba' => 'sheilah-gashumba',
        'taaoma' => 'taaooma',
        'taoma' => 'taaooma',
        'tarboun' => 'saleh-tarboun',
        'theseyram' => 'kwame-agyei',
        'tosin-silverdam-media' => 'tosin-silverdam',
        'tumi-sibanda' => 'anesu-mupotaringa',
        'wahukagwi' => 'wahu-kagwi',
        'wizkid-ayodeji' => 'wizkid',
        'yasmine-debuc-sagoe' => 'yasmine-de-buc-sagoe',
        'yassie' => 'yassie-popat',
    ];

    public function up(): void
    {
        Schema::create('creator_redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->foreignId('creator_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        $ids = DB::table('creators')->whereIn('slug', self::MERGED)->pluck('id', 'slug');

        foreach (self::MERGED as $old => $current) {
            if (isset($ids[$current])) {
                DB::table('creator_redirects')->insert([
                    'slug' => $old, 'creator_id' => $ids[$current], 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_redirects');
    }
};
