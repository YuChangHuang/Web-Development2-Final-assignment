// Published research behind the sizing method, shown on the home page and /methodology.
// Only list work the method uses or directly builds on, with real citations, and say what we take from it.
// The numbers in `use` must match app/src/Services/RiderModel.php and FitAnalysisService.php.
export const FIT_REFERENCES = [
  {
    id: 'holliday-2021',
    short: 'Holliday & Swart 2021',
    cite: 'Holliday, W. & Swart, J. (2021). Anthropometrics, flexibility and training history as determinants for bicycle configuration. Sports Medicine and Health Science, 3(2), 93–100.',
    use: 'Measured 50 trained road cyclists: knee bent 36 ± 7° and ankle at 116 ± 7° at the bottom of the stroke, reach 35.9% of stature, drop 13.0% of saddle height, and less flexible riders on lower saddles. Our leg model aims for these angles, and our bar target uses these measures.',
    url: 'https://doi.org/10.1016/j.smhs.2021.02.007',
    linkText: 'doi:10.1016/j.smhs.2021.02.007',
  },
  {
    id: 'swart-2019',
    short: 'Swart & Holliday 2019',
    cite: 'Swart, J. & Holliday, W. (2019). Cycling biomechanics optimization: the (r)evolution of bicycle fitting. Current Sports Medicine Reports, 18(12), 490–496.',
    use: 'Review of modern bike fitting: sets saddle height by knee angle at the bottom of the stroke rather than by an inseam multiplier.',
    url: 'https://doi.org/10.1249/JSR.0000000000000665',
    linkText: 'doi:10.1249/JSR.0000000000000665',
  },
  {
    id: 'husband-2024',
    short: 'Husband et al. 2024',
    cite: 'Husband, S. P., Wainwright, B., Wilson, F., Crump, D., Mockler, D., Carragher, P., Nugent, F. & Simms, C. K. (2024). Cycling position optimisation: a systematic review of the impact of positional changes on biomechanical and physiological factors in cycling. Journal of Sports Sciences.',
    use: 'Systematic review of 47 studies. It finds most of them low in quality, which is why we present every result as a starting point, not a final fit.',
    url: 'https://doi.org/10.1080/02640414.2024.2394752',
    linkText: 'doi:10.1080/02640414.2024.2394752',
  },
  {
    id: 'bini-hume-2016',
    short: 'Bini & Hume 2016',
    cite: 'Bini, R. R. & Hume, P. (2016). A comparison of static and dynamic measures of lower limb joint angles in cycling: application to bicycle fitting. Human Movement, 17(1), 36–42.',
    use: 'Static and pedalling knee angles at 6 o’clock differ by about 8°. Our 36° target is a static value, measured the same way as in Holliday & Swart.',
    url: 'https://doi.org/10.1515/humo-2016-0005',
    linkText: 'doi:10.1515/humo-2016-0005',
  },
  {
    id: 'priego-2016',
    short: 'Priego Quesada et al. 2016',
    cite: 'Priego Quesada, J. I., Jacques, T. C., Bini, R. R. & Carpes, F. P. (2016). Importance of static adjustment of knee angle to determine saddle height in cycling. Journal of Science and Cycling, 5(1).',
    use: 'Shows the same static versus pedalling gap (about 10°) and why a knee-angle target only makes sense with its measuring method.',
    url: 'https://core.ac.uk/download/71060472.pdf',
    linkText: 'Full text (PDF)',
  },
  {
    id: 'bini-2011',
    short: 'Bini, Hume & Croft 2011',
    cite: 'Bini, R., Hume, P. A. & Croft, J. L. (2011). Effects of bicycle saddle height on knee injury risk and cycling performance. Sports Medicine, 41(6), 463–476.',
    use: 'Review of saddle-height methods: knee angle is a better guide than inseam percentages alone.',
    url: 'https://pubmed.ncbi.nlm.nih.gov/21615188/',
    linkText: 'PubMed',
  },
  {
    id: 'barratt-2011',
    short: 'Barratt et al. 2011',
    cite: 'Barratt, P. R., Korff, T., Elmer, S. J. & Martin, J. C. (2011). Effect of crank length on joint-specific power during maximal cycling. Medicine & Science in Sports & Exercise, 43(9), 1689–1697.',
    use: 'Crank lengths from 150 to 190 mm did not change how power is shared between hip, knee and ankle, so we choose crank length for fit and comfort. The leg model then lowers the saddle for longer cranks.',
    url: 'https://doi.org/10.1249/MSS.0b013e3182125e96',
    linkText: 'doi:10.1249/MSS.0b013e3182125e96',
  },
  {
    id: 'winter-2009',
    short: 'Winter 2009',
    cite: 'Winter, D. A. (2009). Biomechanics and Motor Control of Human Movement (4th ed.). Wiley.',
    use: 'Standard body-segment proportions (thigh, shank, ankle height, foot length) used to build the leg model from your height and inseam.',
  },
]

// Studies the sizing report cites for what a part does to the rider (comfort, injury risk, power, drag).
// They do not set any number in the method; they explain why a verdict matters. Keep each `use` to what the
// study found. Shown on /methodology (own-bike section) and linked from each part in the report.
export const REPORT_EVIDENCE = [
  {
    id: 'wang-2019',
    short: 'Wang et al. 2019',
    cite: 'Wang, Y., Liang, L., Wang, D., Tang, Y., Wu, X., Li, L. & Liu, Y. (2019). Cycling with low saddle height is related to increased knee adduction moments in healthy recreational cyclists. European Journal of Sport Science, 20(4), 461–467.',
    use: '20 recreational cyclists at four saddle heights: the lowest gave the largest knee flexion (58.5°) and the highest knee adduction moment (11.9 Nm); higher saddles reduced both.',
    url: 'https://doi.org/10.1080/17461391.2019.1635651',
    linkText: 'doi:10.1080/17461391.2019.1635651',
  },
  {
    id: 'fintelman-2014',
    short: 'Fintelman et al. 2014',
    cite: 'Fintelman, D. M., Sterling, M., Hemida, H. & Li, F. X. (2014). Optimal cycling time trial position models: aerodynamics versus power output and metabolic energy. Journal of Biomechanics, 47(8), 1894–1898.',
    use: 'Data from 19 time-trial cyclists at torso angles of 0–24°: a lower torso cuts drag but costs power. Below about 30 km/h a more upright position is better; aerodynamics outweigh power losses only above about 46 km/h.',
    url: 'https://doi.org/10.1016/j.jbiomech.2014.02.029',
    linkText: 'doi:10.1016/j.jbiomech.2014.02.029',
  },
  {
    id: 'van-hoof-2012',
    short: 'Van Hoof et al. 2012',
    cite: 'Van Hoof, W., Volkaerts, K., O’Sullivan, K., Verschueren, S. & Dankaerts, W. (2012). Comparing lower lumbar kinematics in cyclists with low back pain (flexion pattern) versus asymptomatic controls: field study using a wireless posture monitoring system. Manual Therapy, 17(4), 312–317.',
    use: 'Cyclists with low back pain rode with more lower-back flexion than pain-free cyclists.',
    url: 'https://pubmed.ncbi.nlm.nih.gov/22436688/',
    linkText: 'PubMed',
  },
  {
    id: 'slane-2011',
    short: 'Slane et al. 2011',
    cite: 'Slane, J., Timmerman, M., Ploeg, H. L. & Thelen, D. G. (2011). The influence of glove and hand position on pressure over the ulnar nerve during cycling. Clinical Biomechanics, 26(6), 642–648.',
    use: '36 cyclists: pressure over the ulnar nerve reached 134–165 kPa without gloves, highest in the drops; padded gloves cut it by 10–28%. The authors warn this load can damage the nerve if held.',
    url: 'https://doi.org/10.1016/j.clinbiomech.2011.03.003',
    linkText: 'doi:10.1016/j.clinbiomech.2011.03.003',
  },
  {
    id: 'martin-2007',
    short: 'Martin et al. 2007',
    cite: 'Martin, J. C., Davidson, C. J. & Pardyjak, E. R. (2007). Understanding sprint-cycling performance: the integration of muscle power, resistance, and modeling. International Journal of Sports Physiology and Performance, 2(1), 5–21.',
    use: 'Review: over commercially available cranks (165–180 mm) crank length was not a significant factor in maximal power; only 50 mm differences gave small changes.',
    url: 'https://doi.org/10.1123/ijspp.2.1.5',
    linkText: 'doi:10.1123/ijspp.2.1.5',
  },
]

// Studies behind the video fit check (frontend/src/utils/videoFit, app/src/Services/VideoFitAdvice.php).
export const VIDEO_EVIDENCE = [
  {
    id: 'ferrer-roca-2012',
    short: 'Ferrer-Roca et al. 2012',
    cite: 'Ferrer-Roca, V., Roig, A., Galilea, P. & García-López, J. (2012). Influence of saddle height on lower limb kinematics in well-trained cyclists: static vs. dynamic evaluation in bike fitting. Journal of Strength and Conditioning Research, 26(11), 3025–3029.',
    url: 'https://www.bisp-surf.de/Record/PU201302001220',
    linkText: 'BISp SURF record',
  },
  {
    id: 'bini-2024',
    short: 'Bini, Nascimento & Nibali 2024',
    cite: 'Bini, R. R., Nascimento, V. B. & Nibali, A. (2024). Validity of neural networks in determining lower limb kinematics in stationary cycling. Sport Sciences for Health, 20, 127–136.',
    url: 'https://doi.org/10.1007/s11332-023-01075-7',
    linkText: 'doi:10.1007/s11332-023-01075-7',
  },
  {
    id: 'bini-hume-2016-video',
    short: 'Bini & Hume 2016',
    cite: 'Bini, R. R. & Hume, P. (2016). A comparison of static and dynamic measures of lower limb joint angles in cycling: application to bicycle fitting. Human Movement, 17(1), 36–42.',
    url: 'https://doi.org/10.1515/humo-2016-0005',
    linkText: 'doi:10.1515/humo-2016-0005',
  },
]
